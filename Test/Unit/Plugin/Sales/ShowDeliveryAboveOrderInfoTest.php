<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Plugin\Sales;

use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Sales\Block\Adminhtml\Order\View\Info;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Plugin\Sales\ShowDeliveryAboveOrderInfo;

class ShowDeliveryAboveOrderInfoTest extends TestCase
{
    public function testPrintsTheBlockBeforeOrderInfo(): void
    {
        $result = (new ShowDeliveryAboveOrderInfo())->afterToHtml($this->info('order_info', true), '<info/>');

        $this->assertSame('<np/><info/>', $result);
    }

    public function testPageWithoutTheBlockIsUntouched(): void
    {
        $result = (new ShowDeliveryAboveOrderInfo())->afterToHtml($this->info('order_info', false), '<info/>');

        $this->assertSame('<info/>', $result);
    }

    public function testOtherInfoBlocksAreUntouched(): void
    {
        $result = (new ShowDeliveryAboveOrderInfo())->afterToHtml($this->info('other_info', true), '<info/>');

        $this->assertSame('<info/>', $result);
    }

    private function info(string $name, bool $pageHasBlock): Info
    {
        $delivery = $this->createMock(AbstractBlock::class);
        $delivery->method('toHtml')->willReturn('<np/>');
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getBlock')
            ->with('yu_novaposhta_order_delivery')
            ->willReturn($pageHasBlock ? $delivery : false);
        $info = $this->createMock(Info::class);
        $info->method('getNameInLayout')->willReturn($name);
        $info->method('getLayout')->willReturn($layout);

        return $info;
    }
}
