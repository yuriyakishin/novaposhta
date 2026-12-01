<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Quote;

use Magento\Quote\Model\Quote\Config as QuoteConfig;
use Yu\NovaPoshta\Model\Config;

/**
 * Loads the configured dimension attributes into cart products.
 */
class AddDimensionAttributes
{
    public function __construct(
        private readonly Config $config,
    ) {
    }

    /**
     * Load the configured dimension attributes with quote items.
     *
     * @param QuoteConfig $subject
     * @param string[] $result
     * @return string[]
     */
    public function afterGetProductAttributes(QuoteConfig $subject, array $result): array
    {
        return array_values(array_unique(array_merge($result, array_values($this->config->getDimensionAttributes()))));
    }
}
