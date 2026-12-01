<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Data;

use Yu\NovaPoshta\Api\Data\StreetInterface;

class Street implements StreetInterface
{
    public function __construct(
        private readonly string $ref,
        private readonly string $name,
        private readonly ?string $type = null,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getRef(): string
    {
        return $this->ref;
    }

    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritdoc
     */
    public function getType(): ?string
    {
        return $this->type;
    }
}
