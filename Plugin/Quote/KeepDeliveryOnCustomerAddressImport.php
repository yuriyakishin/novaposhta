<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Quote;

use Magento\Quote\Model\Quote\Address;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\Delivery\AddressWriter;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;

/**
 * Every cart save copies a saved customer address over the cart address again; the point or courier
 * address chosen for the same city must win. A saved address in another city drops nothing and wins.
 */
class KeepDeliveryOnCustomerAddressImport
{
    public function __construct(
        private readonly AddressWriter $addressWriter,
        private readonly CityLookup $cityLookup,
    ) {
    }

    /**
     * Put the chosen point back into the street, city and postcode after a saved customer address overwrote them.
     *
     * @param Address $subject
     * @param Address $result
     * @return Address
     */
    public function afterImportCustomerAddressData(Address $subject, Address $result): Address
    {
        $cityRef = (string)$result->getData(AddressFields::CITY_REF);
        if ($result->getAddressType() !== Address::TYPE_SHIPPING
            || $result->getData(AddressFields::SERVICE_TYPE) === null
            || $cityRef === ''
        ) {
            return $result;
        }
        if ($result->getData(AddressWriter::APPLIED_FLAG)
            || $this->cityLookup->hasName($cityRef, (string)$result->getCity())
        ) {
            $quote = $result->getQuote();
            $this->addressWriter->fillStandardFields($result, $quote ? (int)$quote->getStoreId() : null);
        }

        return $result;
    }
}
