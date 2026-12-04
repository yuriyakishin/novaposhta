<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\InternetDocumentManagementInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Api\TrackingUpdaterInterface;
use Yu\NovaPoshta\Controller\Adminhtml\InternetDocument\Delete;
use Yu\NovaPoshta\Controller\Adminhtml\InternetDocument\UpdateStatus;

class RedirectBackTest extends TestCase
{
    private const DOCUMENT_ID = 3;
    private const ORDER_ID = 42;

    private array $params = [];
    private ?array $redirectedTo = null;
    private InternetDocumentRepositoryInterface&MockObject $documentRepository;
    private Context&MockObject $context;

    protected function setUp(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(fn (string $name) => $this->params[$name] ?? null);
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnCallback(function (string $path, array $params) use ($redirect) {
            $this->redirectedTo = [$path, $params];

            return $redirect;
        });
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);
        $this->context = $this->createMock(Context::class);
        $this->context->method('getRequest')->willReturn($request);
        $this->context->method('getResultRedirectFactory')->willReturn($redirectFactory);
        $this->context->method('getMessageManager')->willReturn($this->createMock(ManagerInterface::class));

        $document = $this->createMock(InternetDocumentInterface::class);
        $document->method('getOrderId')->willReturn(self::ORDER_ID);
        $document->method('getNumber')->willReturn('20450000000001');
        $this->documentRepository = $this->createMock(InternetDocumentRepositoryInterface::class);
        $this->documentRepository->method('getById')->willReturnCallback(
            fn (int $id) => $id === self::DOCUMENT_ID ? $document : throw new NoSuchEntityException(__('No waybill.'))
        );
    }

    public function testDeleteReturnsToTheShipment(): void
    {
        $this->params = ['id' => self::DOCUMENT_ID, 'shipment_id' => '7'];
        $this->delete()->execute();

        $this->assertSame(['adminhtml/order_shipment/view', ['shipment_id' => 7]], $this->redirectedTo);
    }

    public function testDeleteReturnsToTheOrderWithoutShipment(): void
    {
        $this->params = ['id' => self::DOCUMENT_ID];
        $this->delete()->execute();

        $this->assertSame(['sales/order/view', ['order_id' => self::ORDER_ID]], $this->redirectedTo);
    }

    public function testDeleteOfUnknownWaybillGoesToOrderList(): void
    {
        $this->params = ['id' => 999];
        $this->delete()->execute();

        $this->assertSame(['sales/order/index', []], $this->redirectedTo);
    }

    public function testDeleteOfUnknownWaybillStillReturnsToTheShipment(): void
    {
        $this->params = ['id' => 999, 'shipment_id' => '7'];
        $this->delete()->execute();

        $this->assertSame(['adminhtml/order_shipment/view', ['shipment_id' => 7]], $this->redirectedTo);
    }

    public function testUpdateStatusReturnsToTheShipment(): void
    {
        $this->params = ['id' => self::DOCUMENT_ID, 'shipment_id' => '7'];
        $this->updateStatus()->execute();

        $this->assertSame(['adminhtml/order_shipment/view', ['shipment_id' => 7]], $this->redirectedTo);
    }

    public function testUpdateStatusReturnsToTheOrderWithoutShipment(): void
    {
        $this->params = ['id' => self::DOCUMENT_ID, 'shipment_id' => '0'];
        $this->updateStatus()->execute();

        $this->assertSame(['sales/order/view', ['order_id' => self::ORDER_ID]], $this->redirectedTo);
    }

    private function delete(): Delete
    {
        return new Delete(
            $this->context,
            $this->createMock(InternetDocumentManagementInterface::class),
            $this->documentRepository
        );
    }

    private function updateStatus(): UpdateStatus
    {
        $updater = $this->createMock(TrackingUpdaterInterface::class);
        $updater->method('update')->willReturnCallback(fn (int $id) => $this->documentRepository->getById($id));

        return new UpdateStatus($this->context, $updater, $this->documentRepository);
    }
}
