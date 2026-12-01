<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Quote;

use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\ToOrderAddress;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Yu\NovaPoshta\Model\Delivery\AddressFields;

/**
 * Carries the Nova Poshta choice into the order address: the core converter reads fieldset.xml
 * but then sets only fields that OrderAddressInterface has setters for, dropping custom columns.
 */
class CopyDeliveryToOrderAddress
{
    /**
     * Copy the Nova Poshta columns that the core converter drops to the order address.
     *
     * @param ToOrderAddress $subject
     * @param OrderAddressInterface $result
     * @param Address $object
     * @param array<string, mixed> $data
     * @return OrderAddressInterface
     */
    public function afterConvert(
        ToOrderAddress $subject,
        OrderAddressInterface $result,
        Address $object,
        $data = []
    ): OrderAddressInterface {
        if (!$result instanceof DataObject) {
            return $result;
        }
        foreach (AddressFields::ALL as $column) {
            if ($object->getData($column) !== null) {
                $result->setData($column, $object->getData($column));
            }
        }

        return $result;
    }
}
