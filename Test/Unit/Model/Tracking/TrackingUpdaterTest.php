<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Tracking;

use Magento\Framework\Event\ManagerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\InternetDocument;
use Yu\NovaPoshta\Model\InternetDocument\PhoneNormalizer;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument\Collection;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument\CollectionFactory;
use Yu\NovaPoshta\Model\Tracking\TrackingUpdater;
use Yu\NovaPoshta\Test\Unit\FakeNovaPoshtaTrait;
use Yu\NovaPoshtaApi\Transport\FakeTransport;

class TrackingUpdaterTest extends TestCase
{
    use FakeNovaPoshtaTrait;

    private const NUMBER = '20450000000001';

    private FakeTransport $transport;
    private InternetDocumentRepositoryInterface&MockObject $documentRepository;
    private OrderRepositoryInterface&MockObject $orderRepository;
    private ManagerInterface&MockObject $eventManager;
    private Order&MockObject $order;
    /** @var list<InternetDocument> */
    private array $pending = [];
    private TrackingUpdater $updater;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->documentRepository = $this->createMock(InternetDocumentRepositoryInterface::class);
        $this->order = $this->order();
        $this->orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $this->orderRepository->method('get')->willReturnCallback(fn (): Order => $this->order);
        $this->eventManager = $this->createMock(ManagerInterface::class);
        $config = $this->createMock(Config::class);
        $config->method('getTrackingStopDays')->willReturn(30);
        $config->method('getTrackingNotFoundDays')->willReturn(7);
        $collection = $this->createMock(Collection::class);
        $collection->method('addFieldToFilter')->willReturnSelf();
        $collection->method('setOrder')->willReturnSelf();
        $collection->method('getIterator')->willReturnCallback(fn () => new \ArrayIterator($this->pending));
        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        $this->updater = new TrackingUpdater(
            $collectionFactory,
            $this->documentRepository,
            $this->orderRepository,
            $this->givenNovaPoshta($this->transport),
            new PhoneNormalizer(),
            $config,
            $this->eventManager,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testChangedStatusIsSavedAndAnnounced(): void
    {
        $document = $this->givenDocument(statusCode: 4);
        $this->transport->addSuccess([$this->status(self::NUMBER, 7, 'Прибув у відділення', '2030-01-05 13:00:00')]);
        $this->documentRepository->expects($this->once())->method('save')->with($document);
        $this->eventManager->expects($this->once())->method('dispatch')->with(
            TrackingUpdater::EVENT,
            ['document' => $document, 'old_code' => 4, 'new_code' => 7]
        );

        $this->updater->update(1);

        $this->assertSame(7, $document->getStatusCode());
        $this->assertSame('Прибув у відділення', $document->getStatusText());
        $this->assertSame('2030-01-05', $document->getEstimatedDeliveryDate());
        $this->assertNotNull($document->getStatusUpdatedAt());
        $this->assertFalse($document->isFinal());
        $this->assertSame(
            [['DocumentNumber' => self::NUMBER, 'Phone' => '380501234567']],
            $this->transport->getRequestPayload()['methodProperties']['Documents']
        );
    }

    public function testSameStatusIsNotAnnounced(): void
    {
        $document = $this->givenDocument(statusCode: 7);
        $this->transport->addSuccess([$this->status(self::NUMBER, 7, 'Прибув у відділення')]);
        $this->eventManager->expects($this->never())->method('dispatch');

        $this->updater->update(1);

        $this->assertNotNull($document->getStatusUpdatedAt());
    }

    public function testDeliveryFinishesTrackingAndCommentsTheOrder(): void
    {
        $document = $this->givenDocument(statusCode: 7);
        $this->transport->addSuccess([$this->status(self::NUMBER, 9, 'Отримано')]);
        $this->order->expects($this->once())->method('addCommentToStatusHistory')
            ->with('Nova Poshta: parcel 20450000000001 was received by the customer.');
        $this->orderRepository->expects($this->once())->method('save')->with($this->order);

        $this->updater->update(1);

        $this->assertTrue($document->isFinal());
    }

    public function testReturnFinishesTrackingWithoutComment(): void
    {
        $document = $this->givenDocument(statusCode: 7);
        $this->transport->addSuccess([$this->status(self::NUMBER, 102, 'Відмова')]);
        $this->order->expects($this->never())->method('addCommentToStatusHistory');

        $this->updater->update(1);

        $this->assertTrue($document->isFinal());
    }

    /**
     * @dataProvider notFoundProvider
     */
    public function testNotFoundNumberStopsAfterItsTerm(int $ageDays, bool $final): void
    {
        $document = $this->givenDocument(statusCode: 3, ageDays: $ageDays);
        $this->transport->addSuccess([$this->status(self::NUMBER, 3, 'Номер не знайдено')]);

        $this->updater->update(1);

        $this->assertSame($final, $document->isFinal());
    }

    public static function notFoundProvider(): array
    {
        return ['young' => [6, false], 'old' => [7, true]];
    }

    public function testOldWaybillStopsWhateverTheStatus(): void
    {
        $document = $this->givenDocument(statusCode: 5, ageDays: 30);
        $this->transport->addSuccess([$this->status(self::NUMBER, 5, 'Прямує до міста')]);

        $this->updater->update(1);

        $this->assertTrue($document->isFinal());
    }

    public function testPartialAnswerKeepsTheFirstBatch(): void
    {
        $statuses = [];
        for ($i = 1; $i <= 101; $i++) {
            $number = sprintf('2045%010d', $i);
            $this->pending[] = $this->document($number, 4);
            $statuses[] = $this->status($number, 7, 'Прибув у відділення');
        }
        $this->transport->addSuccess(array_slice($statuses, 0, 100));
        $this->transport->addFailure();

        $this->assertSame(100, $this->updater->updatePending());
        $this->assertSame(7, $this->pending[0]->getStatusCode());
        $this->assertSame(4, $this->pending[100]->getStatusCode());
    }

    private function givenDocument(int $statusCode, int $ageDays = 1): InternetDocument
    {
        $document = $this->document(self::NUMBER, $statusCode, $ageDays);
        $this->documentRepository->method('getById')->with(1)->willReturn($document);

        return $document;
    }

    private function document(string $number, int $statusCode, int $ageDays = 1): InternetDocument
    {
        $document = $this->getMockBuilder(InternetDocument::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $document->setOrderId(10);
        $document->setNumber($number);
        $document->setStatusCode($statusCode);
        $document->setData('created_at', gmdate('Y-m-d H:i:s', time() - $ageDays * 86400 - 60));

        return $document;
    }

    private function status(string $number, int $code, string $text, ?string $eta = null): array
    {
        return ['Number' => $number, 'StatusCode' => (string)$code, 'Status' => $text, 'ScheduledDeliveryDate' => $eta];
    }

    private function order(): Order&MockObject
    {
        $address = $this->getMockBuilder(Address::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $address->setData('telephone', '050 123 45 67');
        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getShippingAddress', 'addCommentToStatusHistory'])
            ->getMock();
        $order->method('getShippingAddress')->willReturn($address);
        $order->setData('store_id', 1);

        return $order;
    }
}
