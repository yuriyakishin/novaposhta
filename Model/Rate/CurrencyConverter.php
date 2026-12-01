<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Rate;

use Magento\Directory\Model\CurrencyFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Nova Poshta works in UAH; rates and settings are in the store base currency.
 */
class CurrencyConverter
{
    private const UAH = 'UAH';

    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly CurrencyFactory $currencyFactory,
    ) {
    }

    /**
     * Convert a base currency amount to UAH.
     *
     * @param float $amount
     * @param int|null $storeId
     * @return float|null null when Magento has no rate to UAH
     */
    public function toUah(float $amount, ?int $storeId = null): ?float
    {
        $rate = $this->getRate($storeId);

        return $rate === null ? null : $amount * $rate;
    }

    /**
     * Convert a UAH amount to the base currency.
     *
     * @param float $amount
     * @param int|null $storeId
     * @return float|null null when Magento has no rate to UAH
     */
    public function fromUah(float $amount, ?int $storeId = null): ?float
    {
        $rate = $this->getRate($storeId);

        return $rate === null ? null : round($amount / $rate, 2);
    }

    /**
     * Rate from the store base currency to UAH, or null when no rate is set.
     *
     * @param int|null $storeId
     * @return float|null
     */
    private function getRate(?int $storeId): ?float
    {
        $base = (string)$this->storeManager->getStore($storeId)->getBaseCurrencyCode();
        if ($base === self::UAH) {
            return 1.0;
        }
        $rate = $this->currencyFactory->create()->load($base)->getAnyRate(self::UAH);

        return is_numeric($rate) && (float)$rate > 0 ? (float)$rate : null;
    }
}
