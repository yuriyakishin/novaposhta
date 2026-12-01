<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Block\Adminhtml\InternetDocument\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Yu\NovaPoshta\Api\InternetDocumentManagementInterface;
use Yu\NovaPoshtaApi\Enum\PayerType;
use Yu\NovaPoshtaApi\Enum\PaymentMethod;

/**
 * Waybill parameters prefilled from the order; the manager may change them.
 */
class Form extends Generic
{
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        private readonly InternetDocumentManagementInterface $management,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareForm(): self
    {
        $orderId = (int)$this->getRequest()->getParam('order_id');
        $request = $this->management->getDefaultRequest($orderId);

        $form = $this->_formFactory->create(['data' => [
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save'),
            'method' => 'post',
        ]]);
        $form->setUseContainer(true);
        $fieldset = $form->addFieldset('waybill', ['legend' => __('Waybill')]);

        $fieldset->addField('order_id', 'hidden', ['name' => 'order_id', 'value' => $orderId]);
        $fieldset->addField('weight', 'text', [
            'name' => 'weight', 'label' => __('Weight, kg'), 'required' => true,
            'class' => 'validate-greater-than-zero', 'value' => $request->getWeight(),
        ]);
        $fieldset->addField('seats_amount', 'text', [
            'name' => 'seats_amount', 'label' => __('Places'), 'required' => true,
            'class' => 'validate-digits validate-greater-than-zero', 'value' => $request->getSeatsAmount(),
        ]);
        $dimensions = ['width' => __('Width, cm'), 'height' => __('Height, cm'), 'length' => __('Length, cm')];
        foreach ($dimensions as $id => $label) {
            $fieldset->addField($id, 'text', [
                'name' => $id, 'label' => $label, 'class' => 'validate-digits',
                'value' => $request->{'get' . ucfirst($id)}(),
            ]);
        }
        $fieldset->addField('declared_cost', 'text', [
            'name' => 'declared_cost', 'label' => __('Declared Value, UAH'), 'required' => true,
            'class' => 'validate-zero-or-greater', 'value' => $request->getDeclaredCost(),
        ]);
        $fieldset->addField('description', 'text', [
            'name' => 'description', 'label' => __('Description'), 'required' => true,
            'value' => $request->getDescription(),
        ]);
        $fieldset->addField('payer_type', 'select', [
            'name' => 'payer_type', 'label' => __('Who Pays Delivery'),
            'values' => [
                ['value' => PayerType::Sender->value, 'label' => __('Shop')],
                ['value' => PayerType::Recipient->value, 'label' => __('Customer')],
            ],
            'value' => $request->getPayerType(),
        ]);
        $fieldset->addField('payment_method', 'select', [
            'name' => 'payment_method', 'label' => __('Delivery Payment'),
            'values' => [
                ['value' => PaymentMethod::Cash->value, 'label' => __('Cash')],
                ['value' => PaymentMethod::NonCash->value, 'label' => __('Non-cash (contract)')],
            ],
            'value' => $request->getPaymentMethod(),
        ]);
        $fieldset->addField('cod_amount', 'text', [
            'name' => 'cod_amount', 'label' => __('Cash on Delivery, UAH'), 'class' => 'validate-zero-or-greater',
            'note' => __('Leave empty for no cash on delivery.'), 'value' => $request->getCodAmount(),
        ]);
        $fieldset->addField('send_date', 'date', [
            'name' => 'send_date', 'label' => __('Send Date'), 'required' => true,
            'date_format' => 'yyyy-MM-dd', 'value' => $request->getSendDate(),
        ]);
        $fieldset->addField('is_additional', 'checkbox', [
            'name' => 'is_additional', 'label' => __('Another parcel'), 'value' => 1,
            'note' => __('Tick to create one more waybill for an order that already has one.'),
        ]);

        $this->setForm($form);

        return parent::_prepareForm();
    }
}
