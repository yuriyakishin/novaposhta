<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Block\Adminhtml\Shipment\View;

use Magento\Framework\Registry;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\Shipment\Track;
use Magento\Shipping\Helper\Data as ShippingHelper;
use Magento\Tax\Helper\Data as TaxHelper;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Block\Adminhtml\Shipment\View\Waybills;

class WaybillsTest extends TestCase
{
    private const ORDER_ID = 42;
    private const SHIPMENT_ID = 7;

    private Registry&MockObject $registry;
    private InternetDocumentRepositoryInterface&MockObject $documentRepository;
    private Waybills $block;

    protected function setUp(): void
    {
        $this->registry = $this->createMock(Registry::class);
        $this->documentRepository = $this->createMock(InternetDocumentRepositoryInterface::class);
        $objectManager = new ObjectManager($this);
        // AbstractOrder pulls these helpers from the global object manager
        $objectManager->prepareObjectManager([
            [ShippingHelper::class, $this->createMock(ShippingHelper::class)],
            [TaxHelper::class, $this->createMock(TaxHelper::class)],
        ]);
        $this->block = $objectManager->getObject(Waybills::class, [
            'registry' => $this->registry,
            'documentRepository' => $this->documentRepository,
        ]);
    }

    public function testKeepsWaybillsOfThisShipmentOrTrackedOnIt(): void
    {
        $this->givenShipment(['20450000000002']);
        $linked = $this->document(self::SHIPMENT_ID, '20450000000001');
        $tracked = $this->document(null, '20450000000002');
        $otherShipment = $this->document(8, '20450000000003');
        $notLinked = $this->document(null, '20450000000004');
        $this->documentRepository->expects($this->once())
            ->method('getByOrderId')
            ->with(self::ORDER_ID)
            ->willReturn([$linked, $tracked, $otherShipment, $notLinked]);

        $this->assertSame([$linked, $tracked], $this->block->getDocuments());
        // second call reads the remembered list
        $this->assertSame([$linked, $tracked], $this->block->getDocuments());
    }

    public function testNoShipmentMeansNoWaybills(): void
    {
        $this->registry->method('registry')->willReturn(null);
        $this->documentRepository->expects($this->never())->method('getByOrderId');

        $this->assertSame([], $this->block->getDocuments());
        $this->assertNull($this->block->getReturnShipmentId());
    }

    public function testReturnsToTheShownShipment(): void
    {
        $this->givenShipment([]);

        $this->assertSame(self::SHIPMENT_ID, $this->block->getReturnShipmentId());
    }

    public function testOrderComesFromTheShipment(): void
    {
        $order = $this->givenShipment([]);

        $this->assertSame($order, $this->block->getOrder());
    }

    private function givenShipment(array $trackNumbers): Order
    {
        $order = $this->createMock(Order::class);
        $order->method('getEntityId')->willReturn(self::ORDER_ID);
        $tracks = array_map(function (string $number): Track {
            $track = $this->createMock(Track::class);
            $track->method('getTrackNumber')->willReturn($number);

            return $track;
        }, $trackNumbers);
        $shipment = $this->createMock(Shipment::class);
        $shipment->method('getId')->willReturn((string)self::SHIPMENT_ID);
        $shipment->method('getOrder')->willReturn($order);
        $shipment->method('getTracksCollection')->willReturn($tracks);
        $this->registry->method('registry')->willReturnMap([['current_shipment', $shipment]]);

        return $order;
    }

    private function document(?int $shipmentId, string $number): InternetDocumentInterface
    {
        $document = $this->createMock(InternetDocumentInterface::class);
        $document->method('getShipmentId')->willReturn($shipmentId);
        $document->method('getNumber')->willReturn($number);

        return $document;
    }
}
