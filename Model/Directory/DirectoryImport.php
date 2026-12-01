<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Directory;

use Magento\Framework\FlagManager;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\Data\ImportResultInterface;
use Yu\NovaPoshta\Api\Data\ImportResultInterfaceFactory;
use Yu\NovaPoshta\Api\DirectoryImportInterface;
use Yu\NovaPoshta\Exception\ImportException;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\ResourceModel\DirectoryWriter;
use Yu\NovaPoshtaApi\Api\AddressApiInterface;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;
use Yu\NovaPoshtaApi\Model\City;
use Yu\NovaPoshtaApi\Model\Warehouse;

/**
 * Imports cities and points from the Nova Poshta API in batches; uses a lock to prevent concurrent runs.
 */
class DirectoryImport implements DirectoryImportInterface
{
    public const FLAG_CODE = 'yu_novaposhta_directory_import';
    public const TYPE_CITIES = 'cities';
    public const TYPE_WAREHOUSES = 'warehouses';

    private const LOCK_NAME = 'yu_novaposhta_directory_import';
    private const BATCH_SIZE = AddressApiInterface::DEFAULT_PAGE_SIZE;
    // an answer much smaller than the stored directory means a broken response, not closed points
    private const MIN_SHARE_FOR_CLEANUP = 0.5;

    public function __construct(
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly Config $config,
        private readonly DirectoryWriter $writer,
        private readonly RowMapper $rowMapper,
        private readonly LockManagerInterface $lockManager,
        private readonly FlagManager $flagManager,
        private readonly ImportResultInterfaceFactory $importResultFactory,
        private readonly LoggerInterface $logger,
        private readonly float $pageDelay = 1.0,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function importCities(?callable $progress = null): ImportResultInterface
    {
        return $this->import(
            self::TYPE_CITIES,
            DirectoryWriter::CITY_TABLE,
            static fn (AddressApiInterface $address): \Generator => $address->iterateCities(),
            fn (City $city, string $updatedAt): ?array => $this->rowMapper->mapCity($city, $updatedAt),
            $progress
        );
    }

    /**
     * @inheritdoc
     */
    public function importWarehouses(?callable $progress = null): ImportResultInterface
    {
        return $this->import(
            self::TYPE_WAREHOUSES,
            DirectoryWriter::WAREHOUSE_TABLE,
            static fn (AddressApiInterface $address): \Generator => $address->iterateWarehouses(),
            fn (Warehouse $warehouse, string $updatedAt): ?array
                => $this->rowMapper->mapWarehouse($warehouse, $updatedAt),
            $progress,
            fn () => $this->writer->recalculateWarehouseCount()
        );
    }

    /**
     * Fetch all pages, save them in batches and delete stale rows only after a full and big enough answer.
     *
     * @param string $type
     * @param string $table
     * @param callable(AddressApiInterface): \Generator $fetch
     * @param callable(mixed, string): ?array $map
     * @param callable(int): void|null $progress
     * @param callable(): void|null $afterSave
     * @return ImportResultInterface
     * @throws ImportException
     */
    private function import(
        string $type,
        string $table,
        callable $fetch,
        callable $map,
        ?callable $progress,
        ?callable $afterSave = null
    ): ImportResultInterface {
        if (!$this->lockManager->lock(self::LOCK_NAME, 0)) {
            throw new ImportException(__('Another Nova Poshta directory import is already running.'));
        }
        $start = microtime(true);
        $startedAt = gmdate('Y-m-d H:i:s');

        try {
            $apiKey = $this->config->getImportApiKey();
            if ($apiKey === null) {
                throw new ImportException(__('Nova Poshta API key is not configured.'));
            }
            $storedBefore = $this->writer->count($table);
            $saved = 0;
            $batch = [];
            foreach ($fetch($this->novaPoshtaProvider->forApiKey($apiKey)->address()) as $item) {
                $row = $map($item, $startedAt);
                if ($row === null) {
                    continue;
                }
                $batch[] = $row;
                if (count($batch) === self::BATCH_SIZE) {
                    $saved += $this->flush($table, $batch, $saved, $progress);
                    $batch = [];
                    // a batch is one API page; the API throttles and drops bursts of page requests
                    if ($this->pageDelay > 0) {
                        usleep((int)($this->pageDelay * 1_000_000));
                    }
                }
            }
            $saved += $this->flush($table, $batch, $saved, $progress);

            $cleanupDone = $saved > 0 && $saved >= $storedBefore * self::MIN_SHARE_FOR_CLEANUP;
            $deleted = $cleanupDone ? $this->writer->deleteOlderThan($table, $startedAt) : 0;
            if (!$cleanupDone) {
                $this->logger->warning(sprintf(
                    'Nova Poshta %s import: %d rows received, %d stored before; stale rows kept',
                    $type,
                    $saved,
                    $storedBefore
                ));
            }
            if ($afterSave !== null) {
                $afterSave();
            }

            $duration = round(microtime(true) - $start, 1);
            $this->saveStatus($type, [
                'saved' => $saved,
                'deleted' => $deleted,
                'duration' => $duration,
                'cleanup_done' => $cleanupDone,
                'finished_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->logger->info(sprintf(
                'Nova Poshta %s import: %d saved, %d deleted in %.1f s',
                $type,
                $saved,
                $deleted,
                $duration
            ));

            return $this->importResultFactory->create([
                'saved' => $saved,
                'deleted' => $deleted,
                'duration' => $duration,
                'cleanupDone' => $cleanupDone,
            ]);
        } catch (ImportException $e) {
            $this->saveError($type, $e->getMessage());
            throw $e;
        } catch (NovaPoshtaException $e) {
            $this->logger->error(sprintf('Nova Poshta %s import failed: %s', $type, $e->getMessage()));
            $this->saveError($type, $e->getMessage());
            throw new ImportException(__('Nova Poshta directory import failed: %1', $e->getMessage()), $e);
        } catch (\Exception $e) {
            // DB or mapping failure: record it so the admin status and the module log show it
            $this->logger->critical(
                sprintf('Nova Poshta %s import failed: %s', $type, $e->getMessage()),
                ['exception' => $e]
            );
            $this->saveError($type, $e->getMessage());
            throw new ImportException(__('Nova Poshta directory import failed: %1', $e->getMessage()), $e);
        } finally {
            $this->lockManager->unlock(self::LOCK_NAME);
        }
    }

    /**
     * Save one batch and report the saved row count.
     *
     * @param string $table
     * @param list<array<string, mixed>> $batch
     * @param int $savedBefore
     * @param callable(int): void|null $progress
     * @return int
     */
    private function flush(string $table, array $batch, int $savedBefore, ?callable $progress): int
    {
        if ($batch === []) {
            return 0;
        }
        $this->writer->upsert($table, $batch);
        if ($progress !== null) {
            $progress($savedBefore + count($batch));
        }

        return count($batch);
    }

    /**
     * Record the result of an import type in the status flag shown in the admin.
     *
     * @param string $type
     * @param array<string, mixed> $entry
     * @return void
     */
    private function saveStatus(string $type, array $entry): void
    {
        $data = $this->flagManager->getFlagData(self::FLAG_CODE);
        $data = is_array($data) ? $data : [];
        $data[$type] = $entry;
        $this->flagManager->saveFlag(self::FLAG_CODE, $data);
    }

    /**
     * Record the failure of an import type in the status flag shown in the admin.
     *
     * @param string $type
     * @param string $message
     * @return void
     */
    private function saveError(string $type, string $message): void
    {
        $data = $this->flagManager->getFlagData(self::FLAG_CODE);
        $data = is_array($data) ? $data : [];
        $entry = is_array($data[$type] ?? null) ? $data[$type] : [];
        $entry['error'] = $message;
        $entry['failed_at'] = gmdate('Y-m-d H:i:s');
        $data[$type] = $entry;
        $this->flagManager->saveFlag(self::FLAG_CODE, $data);
    }
}
