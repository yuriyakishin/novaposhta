<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * The module lacks a setting it needs, e.g. the API key.
 */
class NotConfiguredException extends LocalizedException
{
}
