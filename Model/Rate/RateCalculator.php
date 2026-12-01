<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Rate;

use Yu\NovaPoshta\Api\Data\ParcelInterface;
use Yu\NovaPoshta\Api\Data\RateInterface;
use Yu\NovaPoshta\Api\Data\RateInterfaceFactory;
use Yu\NovaPoshta\Api\RateCalculatorInterface;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Config;

/**
 * Store price rules, then the Nova Poshta tariff API, then the configured fallback.
 */
class RateCalculator implements RateCalculatorInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly TariffProvider $tariffProvider,
        private readonly DeliveryDateProvider $deliveryDateProvider,
        private readonly RateInterfaceFactory $rateFactory,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function calculate(
        string $serviceType,
        string $cityRecipientRef,
        ParcelInterface $parcel,
        ?int $storeId = null
    ): ?RateInterface {
        $method = DeliveryMethod::fromServiceType($serviceType);
        if ($method === null) {
            return null;
        }
        // asked even when a store rule sets the price: cash on delivery shows the tariff to the customer
        $carrierCost = $this->tariffProvider->getCost($serviceType, $cityRecipientRef, $parcel, $storeId);
        $freeFrom = $this->config->getFreeShippingThreshold($method, $storeId);
        $fixedPrice = $this->config->getFixedPrice($method, $storeId);

        $isFallback = false;
        if ($freeFrom !== null && $parcel->getDeclaredCost() >= $freeFrom) {
            $price = 0.0;
        } elseif ($fixedPrice !== null) {
            $price = $fixedPrice;
        } elseif ($carrierCost !== null) {
            $price = $carrierCost;
        } else {
            $price = $this->config->getFallbackPrice($method, $storeId);
            if ($price === null) {
                return null;
            }
            $isFallback = true;
        }

        $deliveryDate = $this->config->isDeliveryDateShown($storeId)
            ? $this->deliveryDateProvider->getDate($serviceType, $cityRecipientRef, $storeId)
            : null;

        return $this->rateFactory->create([
            'price' => $price,
            'carrierCost' => $carrierCost,
            'deliveryDate' => $deliveryDate,
            'isFallback' => $isFallback,
        ]);
    }
}
