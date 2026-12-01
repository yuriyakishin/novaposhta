<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Cache;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * Nova Poshta tariffs, delivery dates and street lookups.
 */
class Type extends TagScope
{
    public const TYPE_IDENTIFIER = 'yu_novaposhta';
    public const CACHE_TAG = 'YU_NOVAPOSHTA';

    public function __construct(FrontendPool $cacheFrontendPool)
    {
        parent::__construct($cacheFrontendPool->get(self::TYPE_IDENTIFIER), self::CACHE_TAG);
    }
}
