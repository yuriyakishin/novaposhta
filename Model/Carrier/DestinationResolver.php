<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Carrier;

use Magento\Quote\Model\Quote\Address\RateRequest;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;

/**
 * Recipient city of a rate request: a Ref passed in, the Ref saved at the shipping step,
 * or the directory city with the typed name.
 */
class DestinationResolver
{
    public const REQUEST_CITY_REF = 'novaposhta_city_ref';

    public function __construct(
        private readonly CityLookup $cityLookup,
    ) {
    }

    /**
     * City Ref of the rate request: saved by the checkout, else found by the city name.
     *
     * @param RateRequest $request
     * @return string|null city Ref, or null when city is unknown (hides the carrier)
     */
    public function resolve(RateRequest $request): ?string
    {
        $ref = trim((string)$request->getData(self::REQUEST_CITY_REF));
        if ($ref !== '') {
            return $this->cityLookup->isSelectable($ref) ? $ref : null;
        }
        $city = trim((string)$request->getDestCity());
        if ($city === '') {
            return null;
        }
        // repeated city names resolve to the wrong one by name; the saved Ref is exact while the name still matches
        $savedRef = $this->getSavedCityRef($request);
        if ($savedRef !== null && $this->cityLookup->hasName($savedRef, $city)) {
            return $savedRef;
        }

        return $this->cityLookup->findRefByName($city);
    }

    /**
     * City Ref saved in the cart address by the checkout; all items share one address.
     *
     * @param RateRequest $request
     * @return string|null
     */
    private function getSavedCityRef(RateRequest $request): ?string
    {
        foreach ((array)$request->getAllItems() as $item) {
            $address = $item->getAddress();
            $ref = $address === null ? '' : trim((string)$address->getData(AddressFields::CITY_REF));

            return $ref === '' ? null : $ref;
        }

        return null;
    }
}
