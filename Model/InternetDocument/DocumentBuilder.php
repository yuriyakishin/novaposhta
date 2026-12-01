<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\InternetDocument;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterface;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\Sender\SenderDirectory;
use Yu\NovaPoshtaApi\Enum\PayerType;
use Yu\NovaPoshtaApi\Enum\ServiceType;
use Yu\NovaPoshtaApi\Model\InternetDocument;
use Yu\NovaPoshtaApi\Model\Parameters;
use Yu\NovaPoshtaApi\NovaPoshta;

/**
 * Builds the library waybill from an order, the settings and the manager's request.
 */
class DocumentBuilder
{
    private const TIMEZONE = 'Europe/Kyiv';

    public function __construct(
        private readonly Config $config,
        private readonly SenderDirectory $senderDirectory,
        private readonly RecipientBuilder $recipientBuilder,
    ) {
    }

    /**
     * Waybill data for Nova Poshta from the order and the form; saves the recipient in Nova Poshta.
     *
     * @param Order $order
     * @param InternetDocumentRequestInterface $request
     * @param NovaPoshta $novaPoshta
     * @return InternetDocument
     * @throws LocalizedException
     */
    public function build(
        Order $order,
        InternetDocumentRequestInterface $request,
        NovaPoshta $novaPoshta
    ): InternetDocument {
        $address = $order->getShippingAddress();
        $method = $address === null
            ? null
            : DeliveryMethod::fromServiceType((string)$address->getData(AddressFields::SERVICE_TYPE));
        if ($address === null || $method === null) {
            throw new LocalizedException(__('Order %1 has no Nova Poshta delivery data.', $order->getIncrementId()));
        }
        $storeId = (int)$order->getStoreId();
        $serviceType = $this->serviceType($method, $storeId);
        $sender = $this->sender($storeId);
        $seats = $this->seats($request);
        if ($seats === null && $method === DeliveryMethod::Postomat) {
            throw new LocalizedException(__('Enter the box size: parcel lockers need it.'));
        }

        // last: it saves the recipient in Nova Poshta, so every local check is done before it
        $document = new InternetDocument(
            $sender
            + $this->recipientBuilder->build($address, $method, $novaPoshta)
            + [
                'ServiceType' => $serviceType,
                'PayerType' => $request->getPayerType(),
                'PaymentMethod' => $request->getPaymentMethod(),
                'DateTime' => new \DateTimeImmutable($request->getSendDate(), new \DateTimeZone(self::TIMEZONE)),
                'CargoType' => $request->getCargoType(),
                'Weight' => $request->getWeight(),
                'SeatsAmount' => $request->getSeatsAmount(),
                'Description' => $request->getDescription(),
                'Cost' => $request->getDeclaredCost(),
            ]
        );

        if ($seats !== null) {
            $document['OptionsSeat'] = $seats;
        }

        $codAmount = $request->getCodAmount();
        if ($codAmount !== null) {
            $senderRef = (string)$this->config->getSenderCounterpartyRef($storeId);
            if ($this->senderDirectory->canUsePaymentControl($senderRef)) {
                $document['AfterpaymentOnGoodsCost'] = $codAmount;
            } else {
                $document['BackwardDeliveryData'] = [new Parameters([
                    'PayerType' => PayerType::Recipient,
                    'CargoType' => 'Money',
                    'RedeliveryString' => (string)$codAmount,
                ])];
            }
        }

        return $document;
    }

    /**
     * Sender fields of the waybill from the settings.
     *
     * @param int $storeId
     * @return array<string, mixed>
     * @throws LocalizedException
     */
    private function sender(int $storeId): array
    {
        $counterparty = $this->config->getSenderCounterpartyRef($storeId);
        $contact = $this->config->getSenderContactRef($storeId);
        $city = $this->config->getSenderCityRef($storeId);
        $place = $this->config->getSenderType($storeId) === Config::SENDER_TYPE_DOORS
            ? $this->config->getSenderAddressRef($storeId)
            : $this->config->getSenderWarehouseRef($storeId);
        $phone = $this->config->getSenderPhone($storeId)
            ?? ($counterparty !== null && $contact !== null ? $this->contactPhone($counterparty, $contact) : null);
        if ($counterparty === null || $contact === null || $city === null || $place === null || $phone === null) {
            throw new LocalizedException(__(
                'Fill in the sender in Stores > Configuration > Sales > Delivery Methods > Nova Poshta > Sender and Waybills.'
            ));
        }

        return [
            'Sender' => $counterparty,
            'ContactSender' => $contact,
            'SendersPhone' => (string)preg_replace('/\D+/', '', $phone),
            'CitySender' => $city,
            'SenderAddress' => $place,
        ];
    }

    /**
     * Phone of the sender contact person from the Nova Poshta account.
     *
     * @param string $counterpartyRef
     * @param string $contactRef
     * @return string|null
     */
    private function contactPhone(string $counterpartyRef, string $contactRef): ?string
    {
        foreach ($this->senderDirectory->getContacts($counterpartyRef) as $contact) {
            if ($contact['ref'] === $contactRef && $contact['phone'] !== '') {
                return $contact['phone'];
            }
        }

        return null;
    }

    /**
     * The recipient side comes from the customer's choice, the sender side from the settings.
     *
     * @param DeliveryMethod $method
     * @param int $storeId
     * @return ServiceType
     */
    private function serviceType(DeliveryMethod $method, int $storeId): ServiceType
    {
        $sender = $this->config->getSenderType($storeId) === Config::SENDER_TYPE_DOORS ? 'Doors' : 'Warehouse';
        $recipient = match ($method) {
            DeliveryMethod::Warehouse => 'Warehouse',
            DeliveryMethod::Postomat => 'Postomat',
            DeliveryMethod::Door => 'Doors',
        };

        return ServiceType::tryFrom($sender . $recipient)
            ?? throw new LocalizedException(__('Nova Poshta has no service type %1.', $sender . $recipient));
    }

    /**
     * Seats with sizes; the total weight is split evenly between them.
     *
     * @param InternetDocumentRequestInterface $request
     * @return list<Parameters>|null null when dimensions are not set (door delivery without a box)
     */
    private function seats(InternetDocumentRequestInterface $request): ?array
    {
        if ($request->getWidth() === null || $request->getHeight() === null || $request->getLength() === null) {
            return null;
        }
        $count = max(1, $request->getSeatsAmount());
        $weight = round($request->getWeight() / $count, 3);
        $seats = [];
        for ($i = 0; $i < $count; $i++) {
            $seats[] = new Parameters([
                'weight' => $weight,
                'volumetricWidth' => $request->getWidth(),
                'volumetricHeight' => $request->getHeight(),
                'volumetricLength' => $request->getLength(),
            ]);
        }

        return $seats;
    }
}
