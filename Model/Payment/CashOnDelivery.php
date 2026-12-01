<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Payment;

/**
 * Cash on delivery through Nova Poshta: the customer pays on pickup, delivery included.
 */
class CashOnDelivery
{
    public const CODE = 'novaposhta_cod';
    public const XML_PATH_ACTIVE = 'payment/novaposhta_cod/active';
}
