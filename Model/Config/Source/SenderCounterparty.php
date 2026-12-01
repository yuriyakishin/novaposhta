<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\Sender\SenderDirectory;

class SenderCounterparty implements OptionSourceInterface
{
    public function __construct(
        private readonly SenderDirectory $senderDirectory,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('-- Please Select --')]];
        foreach ($this->senderDirectory->getCounterparties() as $row) {
            $options[] = ['value' => $row['ref'], 'label' => $row['name']];
        }

        return $options;
    }
}
