<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Block\Order;

use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Sales\Model\Order;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;

/**
 * Waybill numbers and their last known status on the customer's order page.
 */
class Tracking extends Template
{
    /**
     * @var string
     */
    protected $_template = 'Yu_NovaPoshta::order/tracking.phtml';

    public function __construct(
        Context $context,
        private readonly Registry $registry,
        private readonly InternetDocumentRepositoryInterface $documentRepository,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Waybills of the order shown to the customer.
     *
     * @return InternetDocumentInterface[]
     */
    public function getDocuments(): array
    {
        $order = $this->registry->registry('current_order');

        return $order instanceof Order ? $this->documentRepository->getByOrderId((int)$order->getEntityId()) : [];
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml(): string
    {
        return $this->getDocuments() === [] ? '' : parent::_toHtml();
    }
}
