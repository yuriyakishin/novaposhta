<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Tracking;

use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Api\TrackingUpdaterInterface;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\InternetDocument\PhoneNormalizer;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument\CollectionFactory;
use Yu\NovaPoshtaApi\Enum\TrackingStatusCode;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;
use Yu\NovaPoshtaApi\Exception\PartialResultException;
use Yu\NovaPoshtaApi\Model\TrackingStatus;

/**
 * Fetches waybill statuses from Nova Poshta and stores them; fires an event on every status change.
 */
class TrackingUpdater implements TrackingUpdaterInterface
{
    public const EVENT = 'yu_novaposhta_tracking_status_changed';

    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly InternetDocumentRepositoryInterface $documentRepository,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly PhoneNormalizer $phoneNormalizer,
        private readonly Config $config,
        private readonly ManagerInterface $eventManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function update(int $internetDocumentId): InternetDocumentInterface
    {
        $document = $this->documentRepository->getById($internetDocumentId);
        $order = $this->getOrder($document);
        try {
            $statuses = $this->novaPoshtaProvider->forStore((int)$order->getStoreId())
                ->tracking()
                ->getStatusDocuments([$document->getNumber() => $this->phone($order)]);
        } catch (NovaPoshtaException $e) {
            throw new LocalizedException(__('Nova Poshta did not return the status: %1', $e->getMessage()), $e);
        }
        $this->apply($document, $order, $statuses[$document->getNumber()] ?? null);

        return $document;
    }

    /**
     * @inheritdoc
     */
    public function updatePending(?callable $progress = null): int
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('is_final', 0);
        $collection->setOrder('status_updated_at', 'ASC');

        // one request per store: stores may use different API keys
        $byStore = [];
        foreach ($collection as $document) {
            try {
                $order = $this->getOrder($document);
            } catch (\Exception $e) {
                $this->logger->warning(
                    sprintf('Nova Poshta tracking: no order for waybill %s', $document->getNumber())
                );
                continue;
            }
            $byStore[(int)$order->getStoreId()][] = [$document, $order];
        }

        $checked = 0;
        foreach ($byStore as $storeId => $pairs) {
            $numbers = [];
            foreach ($pairs as [$document, $order]) {
                $numbers[$document->getNumber()] = $this->phone($order);
            }
            try {
                $statuses = $this->novaPoshtaProvider->forStore($storeId)->tracking()->getStatusDocuments($numbers);
            } catch (PartialResultException $e) {
                $this->logger->warning('Nova Poshta tracking: partial answer: ' . $e->getMessage());
                $statuses = $e->getResult();
            } catch (\Exception $e) {
                $this->logger->warning(
                    sprintf('Nova Poshta tracking for store %d failed: %s', $storeId, $e->getMessage())
                );
                continue;
            }
            foreach ($pairs as [$document, $order]) {
                if (!isset($statuses[$document->getNumber()])) {
                    continue;
                }
                try {
                    $this->apply($document, $order, $statuses[$document->getNumber()]);
                    $checked++;
                } catch (\Exception $e) {
                    $this->logger->error(sprintf(
                        'Nova Poshta tracking: waybill %s not updated: %s',
                        $document->getNumber(),
                        $e->getMessage()
                    ));
                }
                if ($progress !== null) {
                    $progress($checked);
                }
            }
        }

        return $checked;
    }

    /**
     * Save the new status, stop tracking when finished, announce the change and comment a delivered order.
     *
     * @param InternetDocumentInterface $document
     * @param Order $order
     * @param TrackingStatus|null $status
     * @return void
     */
    private function apply(InternetDocumentInterface $document, Order $order, ?TrackingStatus $status): void
    {
        $oldCode = $document->getStatusCode();
        $storeId = (int)$order->getStoreId();
        $now = gmdate('Y-m-d H:i:s');

        if ($status !== null) {
            $code = $status->getCode();
            $rawCode = is_numeric($status->StatusCode) ? (int)$status->StatusCode : null;
            $document->setStatusCode($code?->value ?? $rawCode);
            $text = $status->Status === null ? null : mb_substr(trim((string)$status->Status), 0, 255);
            $document->setStatusText($text);
            $eta = $this->date($status->ScheduledDeliveryDate);
            if ($eta !== null) {
                $document->setEstimatedDeliveryDate($eta);
            }
        }
        $document->setStatusUpdatedAt($now);
        $document->setIsFinal($this->isFinished($document, $status, $storeId));
        $this->documentRepository->save($document);

        $newCode = $document->getStatusCode();
        if ($newCode === $oldCode) {
            return;
        }
        $this->eventManager->dispatch(self::EVENT, [
            'document' => $document,
            'old_code' => $oldCode,
            'new_code' => $newCode,
        ]);
        $wasDelivered = $oldCode !== null && TrackingStatusCode::tryFrom($oldCode)?->isDelivered();
        if (!$wasDelivered && $newCode !== null && TrackingStatusCode::tryFrom($newCode)?->isDelivered()) {
            $order->addCommentToStatusHistory(
                (string)__('Nova Poshta: parcel %1 was received by the customer.', $document->getNumber())
            );
            $this->orderRepository->save($order);
        }
    }

    /**
     * Whether tracking should stop: final status, too old, or not found for too long.
     *
     * @param InternetDocumentInterface $document
     * @param TrackingStatus|null $status
     * @param int $storeId
     * @return bool
     */
    private function isFinished(InternetDocumentInterface $document, ?TrackingStatus $status, int $storeId): bool
    {
        if ($status !== null && $status->isFinal()) {
            return true;
        }
        $age = $this->ageInDays($document->getCreatedAt());
        if ($age >= $this->config->getTrackingStopDays($storeId)) {
            return true;
        }

        return $document->getStatusCode() === TrackingStatusCode::NotFound->value
            && $age >= $this->config->getTrackingNotFoundDays($storeId);
    }

    /**
     * Full days since the waybill was created (stored in UTC).
     *
     * @param string|null $createdAt
     * @return int
     */
    private function ageInDays(?string $createdAt): int
    {
        $created = $createdAt === null ? false : strtotime($createdAt . ' UTC');

        return $created === false ? 0 : (int)floor((time() - $created) / 86400);
    }

    /**
     * Recipient phone for tracking; Nova Poshta returns full details only with it.
     *
     * @param Order $order
     * @return string|null
     */
    private function phone(Order $order): ?string
    {
        $phone = $this->phoneNormalizer->normalize((string)$order->getShippingAddress()?->getTelephone());

        return $phone === '' ? null : $phone;
    }

    /**
     * Convert an API date to Y-m-d; unparsable means null.
     *
     * @param mixed $value
     * @return string|null
     */
    private function date(mixed $value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        $timestamp = strtotime($value);

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }

    /**
     * Order of the waybill.
     *
     * @param InternetDocumentInterface $document
     * @return Order
     */
    private function getOrder(InternetDocumentInterface $document): Order
    {
        /** @var Order $order */
        $order = $this->orderRepository->get($document->getOrderId());

        return $order;
    }
}
