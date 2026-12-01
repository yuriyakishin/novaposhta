<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Cron;

use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\DirectoryImportInterface;
use Yu\NovaPoshta\Exception\ImportException;
use Yu\NovaPoshta\Model\Config;

class ImportDirectory
{
    public function __construct(
        private readonly DirectoryImportInterface $directoryImport,
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Import cities and points; skipped while no API key is set.
     *
     * @return void
     */
    public function execute(): void
    {
        if ($this->config->getImportApiKey() === null) {
            return;
        }

        try {
            $this->directoryImport->importCities();
            $this->directoryImport->importWarehouses();
        } catch (ImportException $e) {
            // the failure is also recorded in the import status shown in the admin
            $this->logger->warning('Nova Poshta directory cron: ' . $e->getMessage());
        }
    }
}
