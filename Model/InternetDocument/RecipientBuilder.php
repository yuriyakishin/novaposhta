<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\InternetDocument;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order\Address;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshtaApi\Exception\ApiException;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;
use Yu\NovaPoshtaApi\NovaPoshta;

/**
 * Recipient fields of a waybill: the recipient (and the door address) is saved in Nova Poshta first,
 * a name and phone alone are rejected by the API.
 */
class RecipientBuilder
{
    public function __construct(
        private readonly PhoneNormalizer $phoneNormalizer,
    ) {
    }

    /**
     * Recipient fields of the waybill from the order shipping address.
     *
     * @param Address $address
     * @param DeliveryMethod $method
     * @param NovaPoshta $novaPoshta
     * @return array<string, mixed>
     * @throws LocalizedException
     */
    public function build(Address $address, DeliveryMethod $method, NovaPoshta $novaPoshta): array
    {
        $cityRef = (string)$address->getData(AddressFields::CITY_REF);
        if ($cityRef === '') {
            throw new LocalizedException(__('The order has no Nova Poshta city.'));
        }
        $warehouseRef = (string)$address->getData(AddressFields::WAREHOUSE_REF);
        if ($method !== DeliveryMethod::Door && $warehouseRef === '') {
            throw new LocalizedException(__('The order has no Nova Poshta point.'));
        }
        $house = trim((string)$address->getData(AddressFields::HOUSE));
        if ($method === DeliveryMethod::Door && ($this->streetName($address) === '' || $house === '')) {
            throw new LocalizedException(__('The order has no street and house for courier delivery.'));
        }
        $firstName = trim((string)$address->getFirstname());
        $lastName = trim((string)$address->getLastname());
        if ($firstName === '' || $lastName === '') {
            throw new LocalizedException(__('The order has no recipient first and last name.'));
        }
        $phone = $this->phoneNormalizer->normalize((string)$address->getTelephone());

        // all order data is checked above: nothing is saved in Nova Poshta for an incomplete order
        $recipient = $this->call(static fn () => $novaPoshta->counterparty()->saveRecipient(
            $firstName,
            $lastName,
            $phone,
            trim((string)$address->getMiddlename()) ?: null
        ));
        if ($method === DeliveryMethod::Door) {
            $streetRef = $this->streetRef($address, $cityRef, $novaPoshta);
            $flat = trim((string)$address->getData(AddressFields::FLAT));
            $doorAddress = $this->call(static fn () => $novaPoshta->address()->save(
                (string)$recipient->Ref,
                $streetRef,
                $house,
                $flat === '' ? null : $flat
            ));
            $warehouseRef = (string)$doorAddress->Ref;
        }

        return [
            'Recipient' => (string)$recipient->Ref,
            'ContactRecipient' => (string)$recipient->getContactPersonRef(),
            'RecipientsPhone' => $phone,
            'CityRecipient' => $cityRef,
            'RecipientAddress' => $warehouseRef,
        ];
    }

    /**
     * Street Ref for courier delivery: the one chosen at checkout, else the street with exactly this name.
     *
     * @param Address $address
     * @param string $cityRef
     * @param NovaPoshta $novaPoshta
     * @return string
     * @throws LocalizedException
     */
    private function streetRef(Address $address, string $cityRef, NovaPoshta $novaPoshta): string
    {
        $streetRef = trim((string)$address->getData(AddressFields::STREET_REF));
        if ($streetRef !== '') {
            return $streetRef;
        }
        $name = $this->streetName($address);
        // a typed name may start with the street type ("вул. "), the API searches by the name itself
        $query = (string)preg_replace('/^\S+\.\s*/u', '', $name);
        $streets = $this->call(static fn () => $novaPoshta->address()->getStreet($cityRef, $query, 1, 50));
        $wanted = $this->normalize($name);
        foreach ($streets as $street) {
            $description = (string)$street->Description;
            if ($this->normalize($description) === $wanted
                || $this->normalize($street->StreetsType . ' ' . $description) === $wanted
            ) {
                return (string)$street->Ref;
            }
        }

        throw new LocalizedException(__(
            'Street "%1" is not in the Nova Poshta street list of the city. Correct the street in the order address.',
            $name
        ));
    }

    /**
     * Street name chosen or typed at checkout.
     *
     * @param Address $address
     * @return string
     */
    private function streetName(Address $address): string
    {
        return trim((string)$address->getData(AddressFields::STREET_NAME));
    }

    /**
     * Lower case with single spaces, for comparing street names.
     *
     * @param string $value
     * @return string
     */
    private function normalize(string $value): string
    {
        return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $value)));
    }

    /**
     * Run an API call; Nova Poshta errors become messages for the manager.
     *
     * @template T
     * @param callable(): T $call
     * @return T
     * @throws LocalizedException
     */
    private function call(callable $call): mixed
    {
        try {
            return $call();
        } catch (ApiException $e) {
            throw new LocalizedException(
                __('Nova Poshta refused the recipient: %1', implode('; ', $e->getErrors()) ?: $e->getMessage()),
                $e
            );
        } catch (NovaPoshtaException $e) {
            // no waybill exists yet, so trying again is safe
            throw new LocalizedException(__('Nova Poshta did not answer while saving the recipient. Try again.'), $e);
        }
    }
}
