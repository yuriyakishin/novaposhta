<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * The directory import failed; the previously imported data is left intact.
 */
class ImportException extends LocalizedException
{
}
