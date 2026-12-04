<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Sales;

use Magento\Sales\Block\Adminhtml\Order\View\Info;

/**
 * The order page prints only named children of its tab, with no place above "Order & Account Information":
 * the Nova Poshta block is printed right before that section.
 */
class ShowDeliveryAboveOrderInfo
{
    private const BLOCK_NAME = 'yu_novaposhta_order_delivery';

    /**
     * Put the Nova Poshta block in front of the order information when the page declares it.
     *
     * @param Info $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(Info $subject, string $result): string
    {
        $layout = $subject->getLayout();
        if ($subject->getNameInLayout() !== 'order_info' || !$layout || !$layout->getBlock(self::BLOCK_NAME)) {
            return $result;
        }

        return $layout->getBlock(self::BLOCK_NAME)->toHtml() . $result;
    }
}
