<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Logger;

use Magento\Framework\Logger\Handler\Base;
use Monolog\Logger;

class Handler extends Base
{
    /**
     * @var string
     */
    protected $fileName = '/var/log/yu_novaposhta.log';

    /**
     * @var int
     */
    protected $loggerType = Logger::INFO;
}
