<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\InternetDocument;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterfaceFactory;
use Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterfaceFactory;
use Yu\NovaPoshta\Api\InternetDocumentManagementInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Payment\CashOnDelivery;
use Yu\NovaPoshta\Model\Rate\CurrencyConverter;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument as InternetDocumentResource;
use Yu\NovaPoshtaApi\Enum\CargoType;
use Yu\NovaPoshtaApi\Enum\PayerType;
use Yu\NovaPoshtaApi\Enum\PaymentMethod;
use Yu\NovaPoshtaApi\Exception\ApiException;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;

class Management implements InternetDocumentManagementInterface
{
    private const LOCK_PREFIX = 'yu_novaposhta_ttn_';
    private const TIMEZONE = 'Europe/Kyiv';

    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly InternetDocumentRepositoryInterface $documentRepository,
        private readonly InternetDocumentResource $documentResource,
        private readonly InternetDocumentInterfaceFactory $documentFactory,
        private readonly InternetDocumentRequestInterfaceFactory $requestFactory,
        private readonly ParcelResolverInterface $parcelResolver,
        private readonly CurrencyConverter $currencyConverter,
        private readonly DocumentBuilder $documentBuilder,
        private readonly ShipmentTracker $shipmentTracker,
        private readonly PdfStorage $pdfStorage,
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly LockManagerInterface $lockManager,
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getDefaultRequest(int $orderId): InternetDocumentRequestInterface
    {
        $order = $this->getNovaPoshtaOrder($orderId);
        $storeId = (int)$order->getStoreId();
        $parcel = $this->parcelResolver->fromOrder($order);
        $box = $this->config->getDefaultBox($storeId);
        $isCod = $order->getPayment()?->getMethod() === CashOnDelivery::CODE;

        $request = $this->requestFactory->create();
        $request->setWeight($parcel->getWeight());
        $request->setSeatsAmount(1);
        $request->setWidth($parcel->getWidth() ?? $box['width']);
        $request->setHeight($parcel->getHeight() ?? $box['height']);
        $request->setLength($parcel->getLength() ?? $box['length']);
        $request->setDeclaredCost($this->toUah($parcel->getDeclaredCost(), $storeId));
        $request->setDescription(
            str_replace('%1', (string)$order->getIncrementId(), $this->config->getWaybillDescription($storeId))
        );
        $request->setCargoType(CargoType::Parcel->value);
        // cash on delivery: the customer pays the delivery to Nova Poshta on pickup
        $request->setPayerType(($isCod ? PayerType::Recipient : PayerType::Sender)->value);
        $request->setPaymentMethod(PaymentMethod::Cash->value);
        $request->setCodAmount($isCod ? $this->toUah((float)$order->getBaseGrandTotal(), $storeId) : null);
        $request->setSendDate($this->sendDate($storeId));
        $request->setIsAdditional(false);

        return $request;
    }

    /**
     * @inheritdoc
     */
    public function create(int $orderId, ?InternetDocumentRequestInterface $request = null): InternetDocumentInterface
    {
        $order = $this->getNovaPoshtaOrder($orderId);
        $request ??= $this->getDefaultRequest($orderId);
        $lockName = self::LOCK_PREFIX . $orderId;
        if (!$this->lockManager->lock($lockName, 0)) {
            throw new LocalizedException(
                __('A waybill for order %1 is being created right now.', $order->getIncrementId())
            );
        }

        try {
            $existing = $this->documentRepository->getByOrderId($orderId);
            if ($existing !== [] && !$request->isAdditional()) {
                throw new LocalizedException(__(
                    'Order %1 already has waybill %2. Tick "Another parcel" to create one more.',
                    $order->getIncrementId(),
                    end($existing)->getNumber()
                ));
            }

            $novaPoshta = $this->novaPoshtaProvider->forStore((int)$order->getStoreId());
            $document = $this->documentBuilder->build($order, $request, $novaPoshta);
            try {
                $created = $novaPoshta->internetDocument()->save($document);
            } catch (ApiException $e) {
                throw new LocalizedException(
                    __('Nova Poshta refused the waybill: %1', implode('; ', $e->getErrors()) ?: $e->getMessage()),
                    $e
                );
            } catch (NovaPoshtaException $e) {
                $this->logger->error(sprintf(
                    'Nova Poshta waybill for order %s: no answer: %s',
                    $order->getIncrementId(),
                    $e->getMessage()
                ));
                throw new LocalizedException(__(
                    'Nova Poshta did not answer. The waybill may have been created: check your Nova Poshta account before trying again.'
                ), $e);
            }

            $record = $this->documentFactory->create();
            $record->setOrderId($orderId);
            $record->setRef((string)$created->Ref);
            $record->setNumber((string)$created->IntDocNumber);
            $record->setServiceType($this->serviceTypeValue($document->ServiceType));
            $record->setCost(is_numeric($created->CostOnSite) ? (float)$created->CostOnSite : null);
            $record->setCodAmount($request->getCodAmount());
            $record->setEstimatedDeliveryDate($this->date($created->EstimatedDeliveryDate));
            try {
                $this->documentRepository->save($record);
            } catch (\Exception $e) {
                // the waybill exists in Nova Poshta: the number must not get lost
                $this->logger->critical(sprintf(
                    'Nova Poshta waybill %s (%s) for order %s was created but not saved: %s',
                    $record->getNumber(),
                    $record->getRef(),
                    $order->getIncrementId(),
                    $e->getMessage()
                ));
                throw new LocalizedException(__(
                    'Waybill %1 was created in Nova Poshta but could not be saved here: %2',
                    $record->getNumber(),
                    $e->getMessage()
                ), $e);
            }

            $this->addShipment($order, $record);
            $this->downloadPdf($novaPoshta, $record);

            return $record;
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }

    /**
     * @inheritdoc
     */
    public function delete(int $internetDocumentId): void
    {
        $record = $this->documentRepository->getById($internetDocumentId);
        $order = $this->orderRepository->get($record->getOrderId());
        try {
            $deleted = $this->novaPoshtaProvider->forStore((int)$order->getStoreId())
                ->internetDocument()
                ->delete([$record->getRef()]);
        } catch (ApiException $e) {
            throw new LocalizedException(__(
                'Nova Poshta did not delete waybill %1: %2',
                $record->getNumber(),
                implode('; ', $e->getErrors()) ?: $e->getMessage()
            ), $e);
        } catch (NovaPoshtaException $e) {
            throw new LocalizedException(__('Nova Poshta did not answer: %1', $e->getMessage()), $e);
        }
        if (!in_array($record->getRef(), $deleted, true)) {
            throw new LocalizedException(__('Nova Poshta did not confirm deleting waybill %1.', $record->getNumber()));
        }

        $this->shipmentTracker->detach($record);
        $this->pdfStorage->delete($record->getRef());
        /** @var \Yu\NovaPoshta\Model\InternetDocument $record */
        $this->documentResource->delete($record);
    }

    /**
     * Order that is shipped by Nova Poshta.
     *
     * @param int $orderId
     * @return Order
     * @throws LocalizedException
     */
    private function getNovaPoshtaOrder(int $orderId): Order
    {
        /** @var Order $order */
        $order = $this->orderRepository->get($orderId);
        if (!str_starts_with((string)$order->getShippingMethod(), Carrier::CODE . '_')) {
            throw new LocalizedException(__('Order %1 is not shipped by Nova Poshta.', $order->getIncrementId()));
        }

        return $order;
    }

    /**
     * Create a Magento shipment with the tracking number when enabled; a failure only logs.
     *
     * @param Order $order
     * @param InternetDocumentInterface $record
     * @return void
     */
    private function addShipment(Order $order, InternetDocumentInterface $record): void
    {
        if (!$this->config->isShipmentCreated((int)$order->getStoreId())) {
            return;
        }
        try {
            $shipmentId = $this->shipmentTracker->attach($order, $record);
            if ($shipmentId !== null) {
                $record->setShipmentId($shipmentId);
                $this->documentRepository->save($record);
            }
        } catch (\Exception $e) {
            // the waybill stays; the manager can ship by hand
            $this->logger->error(sprintf(
                'Nova Poshta waybill %s: shipment for order %s failed: %s',
                $record->getNumber(),
                $order->getIncrementId(),
                $e->getMessage()
            ));
        }
    }

    /**
     * Save the waybill PDF right away; a failure only logs, printing downloads it again.
     *
     * @param \Yu\NovaPoshtaApi\NovaPoshta $novaPoshta
     * @param InternetDocumentInterface $record
     * @return void
     */
    private function downloadPdf(\Yu\NovaPoshtaApi\NovaPoshta $novaPoshta, InternetDocumentInterface $record): void
    {
        try {
            $pdf = $novaPoshta->internetDocument()->printDocuments([$record->getRef()]);
            $this->pdfStorage->save($record->getRef(), $pdf);
        } catch (\Exception $e) {
            // printing downloads it again
            $this->logger->warning(
                sprintf('Nova Poshta waybill %s: PDF not saved: %s', $record->getNumber(), $e->getMessage())
            );
        }
    }

    /**
     * Send date in Kyiv time: tomorrow after the cutoff hour.
     *
     * @param int $storeId
     * @return string
     */
    private function sendDate(int $storeId): string
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone(self::TIMEZONE));
        $date = (int)$now->format('G') >= $this->config->getCutoffHour($storeId) ? $now->modify('+1 day') : $now;

        return $date->format('Y-m-d');
    }

    /**
     * Convert a base currency amount to UAH for the waybill.
     *
     * @param float $amount
     * @param int $storeId
     * @return float
     * @throws LocalizedException when Magento has no rate to UAH
     */
    private function toUah(float $amount, int $storeId): float
    {
        $uah = $this->currencyConverter->toUah($amount, $storeId);
        if ($uah === null) {
            // sending the base amount as UAH would put a wrong cash on delivery on the waybill
            throw new LocalizedException(
                __('Set the currency rate from the base currency to UAH in Stores > Currency Rates.')
            );
        }

        return round($uah, 2);
    }

    /**
     * Convert an API date (d.m.Y) to Y-m-d; unparsable means null.
     *
     * @param mixed $value
     * @return string|null
     */
    private function date(mixed $value): ?string
    {
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!d.m.Y', $value) : false;

        return $date === false ? null : $date->format('Y-m-d');
    }

    /**
     * ServiceType as a string, whether it came as an enum or a string.
     *
     * @param mixed $value
     * @return string|null
     */
    private function serviceTypeValue(mixed $value): ?string
    {
        return $value instanceof \BackedEnum ? (string)$value->value : (is_string($value) ? $value : null);
    }
}
