<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Sender\SenderDirectory;

/**
 * Pickup addresses of the saved sender counterparty, for courier pickup.
 */
class SenderAddress implements OptionSourceInterface
{
    public function __construct(
        private readonly SenderDirectory $senderDirectory,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('-- Please Select --')]];
        $counterpartyRef = $this->config->getSenderCounterpartyRef();
        if ($counterpartyRef === null) {
            return $options;
        }
        foreach ($this->senderDirectory->getAddresses($counterpartyRef) as $row) {
            $options[] = ['value' => $row['ref'], 'label' => $row['name']];
        }

        return $options;
    }
}
