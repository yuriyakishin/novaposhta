<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Setup\Patch\Data;

use Magento\Framework\App\Cache\Manager;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Yu\NovaPoshta\Model\Cache\Type;

/**
 * Turns the module cache type on once: Magento adds new cache types disabled,
 * and without it every checkout step asks Nova Poshta for tariffs again.
 */
class EnableCacheType implements DataPatchInterface
{
    public function __construct(
        private readonly Manager $cacheManager,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function apply(): self
    {
        if (in_array(Type::TYPE_IDENTIFIER, $this->cacheManager->getAvailableTypes(), true)) {
            $this->cacheManager->setEnabled([Type::TYPE_IDENTIFIER], true);
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
