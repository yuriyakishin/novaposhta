<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Block\Adminhtml\InternetDocument;

use Magento\Backend\Block\Widget\Form\Container;

/**
 * Page around the waybill form: "Create Waybill" and "Back" buttons.
 */
class Edit extends Container
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_objectId = 'order_id';
        $this->_blockGroup = 'Yu_NovaPoshta';
        $this->_controller = 'adminhtml_internetDocument';
        $this->_mode = 'edit';
        parent::_construct();

        $this->buttonList->remove('delete');
        $this->buttonList->remove('reset');
        $this->buttonList->update('save', 'label', __('Create Waybill'));
    }

    /**
     * @inheritdoc
     */
    public function getBackUrl(): string
    {
        return $this->getUrl('sales/order/view', ['order_id' => (int)$this->getRequest()->getParam('order_id')]);
    }
}
