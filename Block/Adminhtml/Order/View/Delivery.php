<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Block\Adminhtml\Order\View;

use Magento\Backend\Block\Template\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Sales\Block\Adminhtml\Order\AbstractOrder;
use Magento\Sales\Helper\Admin;
use Yu\NovaPoshta\Api\CityRepositoryInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\Payment\CashOnDelivery;

/**
 * Nova Poshta block of the admin order page: the customer's choice and the waybills.
 */
class Delivery extends AbstractOrder
{
    /**
     * @var string
     */
    protected $_template = 'Yu_NovaPoshta::order/view/delivery.phtml';

    /**
     * @var InternetDocumentInterface[]|null
     */
    private ?array $documents = null;

    public function __construct(
        Context $context,
        Registry $registry,
        Admin $adminHelper,
        private readonly InternetDocumentRepositoryInterface $documentRepository,
        private readonly CityRepositoryInterface $cityRepository,
        array $data = []
    ) {
        parent::__construct($context, $registry, $adminHelper, $data);
    }

    /**
     * Whether the order is shipped with one of the Nova Poshta methods.
     *
     * @return bool
     */
    public function isNovaPoshtaOrder(): bool
    {
        return str_starts_with((string)$this->getOrder()->getShippingMethod(), Carrier::CODE . '_');
    }

    /**
     * Human label of the chosen delivery method.
     *
     * @return string
     */
    public function getMethodLabel(): string
    {
        return match ($this->getMethod()) {
            DeliveryMethod::Warehouse => (string)__('To a branch'),
            DeliveryMethod::Postomat => (string)__('To a parcel locker'),
            DeliveryMethod::Door => (string)__('Courier to the door'),
            null => (string)__('No delivery data'),
        };
    }

    /**
     * Destination city name; falls back to the address city when the city left the directory.
     *
     * @return string|null
     */
    public function getCityName(): ?string
    {
        $ref = (string)$this->getAddressValue(AddressFields::CITY_REF);
        if ($ref === '') {
            return null;
        }
        try {
            return $this->cityRepository->getByRef($ref, (int)$this->getOrder()->getStoreId())->getName();
        } catch (NoSuchEntityException) {
            return (string)$this->getOrder()->getShippingAddress()?->getCity();
        }
    }

    /**
     * Point name, or street, house and flat for the courier.
     *
     * @return string|null
     */
    public function getDestination(): ?string
    {
        if ($this->getMethod() !== DeliveryMethod::Door) {
            return $this->getAddressValue(AddressFields::WAREHOUSE_NAME);
        }
        $flat = $this->getAddressValue(AddressFields::FLAT);

        return trim(sprintf(
            '%s %s%s',
            (string)$this->getAddressValue(AddressFields::STREET_NAME),
            (string)$this->getAddressValue(AddressFields::HOUSE),
            $flat === null ? '' : ', ' . __('apt. %1', $flat)
        ));
    }

    /**
     * Nova Poshta tariff saved at checkout, formatted in the base currency.
     *
     * @return string|null
     */
    public function getCarrierCost(): ?string
    {
        $cost = $this->getAddressValue(AddressFields::CARRIER_COST);

        // plain text: the template escapes it, formatBasePrice() would add a <span>
        return $cost === null ? null : $this->getOrder()->getBaseCurrency()->formatTxt((float)$cost);
    }

    /**
     * Who pays for delivery: the shop, or the customer on pickup with cash on delivery.
     *
     * @return string
     */
    public function getPayerLabel(): string
    {
        return $this->getOrder()->getPayment()?->getMethod() === CashOnDelivery::CODE
            ? (string)__('The customer pays delivery and cash on delivery fee on pickup')
            : (string)__('The shop pays delivery');
    }

    /**
     * Waybills of the order, oldest first.
     *
     * @return InternetDocumentInterface[]
     */
    public function getDocuments(): array
    {
        // the templates ask twice per render
        return $this->documents ??= $this->documentRepository->getByOrderId((int)$this->getOrder()->getEntityId());
    }

    /**
     * Shipment to return to after a waybill action; null returns to the order page.
     *
     * @return int|null
     */
    public function getReturnShipmentId(): ?int
    {
        return null;
    }

    /**
     * Whether the admin user may create waybills.
     *
     * @return bool
     */
    public function canCreate(): bool
    {
        return $this->_authorization->isAllowed('Yu_NovaPoshta::internet_document_create');
    }

    /**
     * Whether the admin user may print waybills and markings.
     *
     * @return bool
     */
    public function canPrint(): bool
    {
        return $this->_authorization->isAllowed('Yu_NovaPoshta::internet_document_print');
    }

    /**
     * Whether the admin user may delete waybills.
     *
     * @return bool
     */
    public function canDelete(): bool
    {
        return $this->_authorization->isAllowed('Yu_NovaPoshta::internet_document_delete');
    }

    /**
     * URL of the new waybill form for this order.
     *
     * @return string
     */
    public function getCreateUrl(): string
    {
        return $this->getUrl('novaposhta/internetDocument/new', ['order_id' => $this->getOrder()->getEntityId()]);
    }

    /**
     * URL that downloads the waybill PDF.
     *
     * @param InternetDocumentInterface $document
     * @return string
     */
    public function getPrintDocumentUrl(InternetDocumentInterface $document): string
    {
        return $this->getUrl('novaposhta/internetDocument/printDocument', ['id' => $document->getId()]);
    }

    /**
     * URL that downloads the marking PDF.
     *
     * @param InternetDocumentInterface $document
     * @return string
     */
    public function getPrintMarkingUrl(InternetDocumentInterface $document): string
    {
        return $this->getUrl('novaposhta/internetDocument/printMarking', ['id' => $document->getId()]);
    }

    /**
     * URL of the waybill delete action (POST).
     *
     * @return string
     */
    public function getDeleteUrl(): string
    {
        return $this->getUrl('novaposhta/internetDocument/delete');
    }

    /**
     * URL of the tracking status refresh action (POST).
     *
     * @return string
     */
    public function getUpdateStatusUrl(): string
    {
        return $this->getUrl('novaposhta/internetDocument/updateStatus');
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml(): string
    {
        return $this->isNovaPoshtaOrder() ? parent::_toHtml() : '';
    }

    /**
     * Delivery method stored in the order shipping address.
     *
     * @return DeliveryMethod|null
     */
    private function getMethod(): ?DeliveryMethod
    {
        return DeliveryMethod::fromServiceType((string)$this->getAddressValue(AddressFields::SERVICE_TYPE));
    }

    /**
     * Read a column of the order shipping address; empty string means null.
     *
     * @param string $column
     * @return string|null
     */
    private function getAddressValue(string $column): ?string
    {
        $value = $this->getOrder()->getShippingAddress()?->getData($column);

        return $value === null || $value === '' ? null : (string)$value;
    }
}
