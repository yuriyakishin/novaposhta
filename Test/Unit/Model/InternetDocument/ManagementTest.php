<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\InternetDocument;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterfaceFactory;
use Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterfaceFactory;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Data\InternetDocumentRequest;
use Yu\NovaPoshta\Model\Data\Parcel;
use Yu\NovaPoshta\Model\InternetDocument;
use Yu\NovaPoshta\Model\InternetDocument\DocumentBuilder;
use Yu\NovaPoshta\Model\InternetDocument\Management;
use Yu\NovaPoshta\Model\InternetDocument\PdfStorage;
use Yu\NovaPoshta\Model\InternetDocument\ShipmentTracker;
use Yu\NovaPoshta\Model\Rate\CurrencyConverter;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument as InternetDocumentResource;
use Yu\NovaPoshta\Test\Unit\FakeNovaPoshtaTrait;
use Yu\NovaPoshtaApi\Enum\ServiceType;
use Yu\NovaPoshtaApi\Model\InternetDocument as ApiDocument;
use Yu\NovaPoshtaApi\Transport\FakeTransport;

class ManagementTest extends TestCase
{
    use FakeNovaPoshtaTrait;

    private const ORDER_ID = 42;

    private Order&MockObject $order;
    private Parcel $parcel;
    private InternetDocumentRepositoryInterface&MockObject $documentRepository;
    private LockManagerInterface&MockObject $lockManager;
    private DocumentBuilder&MockObject $documentBuilder;
    private FakeTransport $transport;
    private bool $lockIsFree = true;
    private ?float $uahRate = 40.0;
    private Management $management;

    protected function setUp(): void
    {
        $this->order = $this->order('novaposhta_novaposhta_to_warehouse', 'checkmo');
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->willReturnCallback(fn (): Order => $this->order);
        $this->documentRepository = $this->createMock(InternetDocumentRepositoryInterface::class);
        $documentFactory = $this->createMock(InternetDocumentInterfaceFactory::class);
        $documentFactory->method('create')->willReturnCallback(
            fn (): InternetDocument => $this->getMockBuilder(InternetDocument::class)
                ->disableOriginalConstructor()
                ->onlyMethods([])
                ->getMock()
        );
        $requestFactory = $this->createMock(InternetDocumentRequestInterfaceFactory::class);
        $requestFactory->method('create')
            ->willReturnCallback(static fn (): InternetDocumentRequest => new InternetDocumentRequest());
        $this->parcel = (new Parcel())->setWeight(2.5)->setDeclaredCost(1000.0);
        $parcelResolver = $this->createMock(ParcelResolverInterface::class);
        $parcelResolver->method('fromOrder')->willReturnCallback(fn (): Parcel => $this->parcel);
        $converter = $this->createMock(CurrencyConverter::class);
        $converter->method('toUah')->willReturnCallback(
            fn (float $amount): ?float => $this->uahRate === null ? null : $amount * $this->uahRate
        );
        $config = $this->createMock(Config::class);
        $config->method('getDefaultBox')->willReturn(['width' => 20, 'height' => 15, 'length' => 30]);
        $config->method('getWaybillDescription')->willReturn('Order %1');
        $config->method('getCutoffHour')->willReturn(24);
        $config->method('isShipmentCreated')->willReturn(false);
        $this->lockManager = $this->createMock(LockManagerInterface::class);
        $this->lockManager->method('lock')->willReturnCallback(fn (): bool => $this->lockIsFree);
        $this->documentBuilder = $this->createMock(DocumentBuilder::class);
        $this->documentBuilder->method('build')
            ->willReturn(new ApiDocument(['ServiceType' => ServiceType::WarehouseWarehouse]));
        $this->transport = new FakeTransport();

        $this->management = new Management(
            $orderRepository,
            $this->documentRepository,
            $this->createMock(InternetDocumentResource::class),
            $documentFactory,
            $requestFactory,
            $parcelResolver,
            $converter,
            $this->documentBuilder,
            $this->createMock(ShipmentTracker::class),
            $this->createMock(PdfStorage::class),
            $this->givenNovaPoshta($this->transport),
            $this->lockManager,
            $config,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testOnlinePaymentDefaults(): void
    {
        $request = $this->management->getDefaultRequest(self::ORDER_ID);

        $this->assertSame('Sender', $request->getPayerType());
        $this->assertNull($request->getCodAmount());
        $this->assertSame(2.5, $request->getWeight());
        $this->assertSame(40000.0, $request->getDeclaredCost());
        $this->assertSame('Order 100000042', $request->getDescription());
        $this->assertSame('Parcel', $request->getCargoType());
        $this->assertSame(1, $request->getSeatsAmount());
        $this->assertFalse($request->isAdditional());
        $this->assertSame(
            (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Kyiv')))->format('Y-m-d'),
            $request->getSendDate()
        );
    }

    public function testCashOnDeliveryMakesTheCustomerPayAndCollectsTheTotal(): void
    {
        $this->order = $this->order('novaposhta_novaposhta_to_warehouse', 'novaposhta_cod');

        $request = $this->management->getDefaultRequest(self::ORDER_ID);

        $this->assertSame('Recipient', $request->getPayerType());
        $this->assertSame(4800.0, $request->getCodAmount());
    }

    public function testBoxSizeFillsWhatTheProductsDoNotHave(): void
    {
        $this->parcel->setWidth(50);

        $request = $this->management->getDefaultRequest(self::ORDER_ID);

        $this->assertSame(50, $request->getWidth());
        $this->assertSame(15, $request->getHeight());
        $this->assertSame(30, $request->getLength());
    }

    public function testMissingRateToUahStopsTheWaybill(): void
    {
        $this->uahRate = null;
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Set the currency rate from the base currency to UAH');

        $this->management->getDefaultRequest(self::ORDER_ID);
    }

    public function testOtherCarrierOrderIsRejected(): void
    {
        $this->order = $this->order('flatrate_flatrate', 'checkmo');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Order 100000042 is not shipped by Nova Poshta.');

        $this->management->getDefaultRequest(self::ORDER_ID);
    }

    public function testSecondWaybillNeedsAnotherParcel(): void
    {
        $existing = $this->createMock(InternetDocumentInterface::class);
        $existing->method('getNumber')->willReturn('20450000000001');
        $this->documentRepository->method('getByOrderId')->willReturn([$existing]);
        $this->lockManager->expects($this->once())->method('unlock');
        $this->expectExceptionMessage('Order 100000042 already has waybill 20450000000001.');

        $this->management->create(self::ORDER_ID);
    }

    public function testBusyOrderIsRejected(): void
    {
        $this->lockIsFree = false;
        $this->expectExceptionMessage('A waybill for order 100000042 is being created right now.');

        $this->management->create(self::ORDER_ID);
    }

    public function testRefusalShowsNovaPoshtaErrors(): void
    {
        $this->documentRepository->method('getByOrderId')->willReturn([]);
        $this->transport->addJsonResponse([
            'success' => false,
            'data' => [],
            'errors' => ['RecipientsPhone is invalid'],
            'warnings' => [],
            'info' => [],
            'errorCodes' => ['20000200068'],
            'warningCodes' => [],
        ]);
        $this->expectExceptionMessage('Nova Poshta refused the waybill: RecipientsPhone is invalid');

        $this->management->create(self::ORDER_ID);
    }

    public function testNoAnswerWarnsThatTheWaybillMayExist(): void
    {
        $this->documentRepository->method('getByOrderId')->willReturn([]);
        $this->transport->addFailure();
        $this->expectExceptionMessage('The waybill may have been created');

        $this->management->create(self::ORDER_ID);
    }

    public function testCreatedWaybillIsSavedOnceAndNotRetried(): void
    {
        $this->documentRepository->method('getByOrderId')->willReturn([]);
        $this->transport->addSuccess([[
            'Ref' => '00000000-0000-0000-0000-0000000000d1',
            'IntDocNumber' => '20450000000002',
            'CostOnSite' => 70,
            'EstimatedDeliveryDate' => '03.01.2030',
        ]]);
        $this->documentRepository->expects($this->once())->method('save');

        $record = $this->management->create(self::ORDER_ID, new InternetDocumentRequest(['cod_amount' => 1200.0]));

        $this->assertSame(self::ORDER_ID, $record->getOrderId());
        $this->assertSame('00000000-0000-0000-0000-0000000000d1', $record->getRef());
        $this->assertSame('20450000000002', $record->getNumber());
        $this->assertSame('WarehouseWarehouse', $record->getServiceType());
        $this->assertSame(70.0, $record->getCost());
        $this->assertSame(1200.0, $record->getCodAmount());
        $this->assertSame('2030-01-03', $record->getEstimatedDeliveryDate());
        $this->assertSame('save', $this->transport->getRequestPayload(0)['calledMethod']);
    }

    private function order(string $shippingMethod, string $paymentMethod): Order&MockObject
    {
        $payment = $this->createMock(Payment::class);
        $payment->method('getMethod')->willReturn($paymentMethod);
        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getPayment'])
            ->getMock();
        $order->method('getPayment')->willReturn($payment);
        $order->setData([
            'entity_id' => self::ORDER_ID,
            'increment_id' => '100000042',
            'store_id' => 1,
            'shipping_method' => $shippingMethod,
            'base_grand_total' => 120.0,
        ]);

        return $order;
    }
}
