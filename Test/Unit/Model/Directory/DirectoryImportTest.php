<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Directory;

use Magento\Framework\FlagManager;
use Magento\Framework\Lock\LockManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\Data\ImportResultInterfaceFactory;
use Yu\NovaPoshta\Exception\ImportException;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Data\ImportResult;
use Yu\NovaPoshta\Model\Directory\DirectoryImport;
use Yu\NovaPoshta\Model\Directory\RowMapper;
use Yu\NovaPoshta\Model\ResourceModel\DirectoryWriter;
use Yu\NovaPoshta\Test\Unit\FakeNovaPoshtaTrait;
use Yu\NovaPoshtaApi\Transport\FakeTransport;

class DirectoryImportTest extends TestCase
{
    use FakeNovaPoshtaTrait;

    private const PAGE_SIZE = 500;

    private FakeTransport $transport;
    private Config&MockObject $config;
    private DirectoryWriter&MockObject $writer;
    private LockManagerInterface&MockObject $lockManager;
    private LoggerInterface&MockObject $logger;
    /** @var array<string, mixed> */
    private array $flag = [];
    /** @var list<array> */
    private array $upserted = [];
    private DirectoryImport $import;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->config = $this->createMock(Config::class);
        $this->config->method('getImportApiKey')->willReturn('test-key');
        $this->writer = $this->createMock(DirectoryWriter::class);
        $this->writer->method('upsert')->willReturnCallback(function (string $table, array $rows): void {
            $this->upserted[] = $rows;
        });
        $this->lockManager = $this->createMock(LockManagerInterface::class);
        $this->lockManager->method('lock')->willReturn(true);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->import = $this->importWith();
    }

    public function testRunningImportIsNotStartedTwice(): void
    {
        $lockManager = $this->createMock(LockManagerInterface::class);
        $lockManager->method('lock')->willReturn(false);
        $import = $this->importWith(lockManager: $lockManager);
        $this->expectException(ImportException::class);
        $this->expectExceptionMessage('already running');

        try {
            $import->importCities();
        } finally {
            $this->assertSame(0, $this->transport->getRequestCount());
        }
    }

    public function testMissingKeyIsRecordedAndUnlocks(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getImportApiKey')->willReturn(null);
        $this->lockManager->expects($this->once())->method('unlock');

        try {
            $this->importWith(config: $config)->importCities();
            $this->fail('No exception');
        } catch (ImportException $e) {
            $this->assertSame('Nova Poshta API key is not configured.', $e->getMessage());
        }
        $this->assertSame('Nova Poshta API key is not configured.', $this->flag['cities']['error']);
    }

    public function testFullImportDeletesStaleRows(): void
    {
        $this->writer->method('count')->willReturn(3);
        $this->transport->addSuccess($this->cities(1, 3));
        $this->writer->expects($this->once())->method('deleteOlderThan')
            ->with(DirectoryWriter::CITY_TABLE, $this->isType('string'))
            ->willReturn(1);

        $result = $this->import->importCities();

        $this->assertSame(3, $result->getSaved());
        $this->assertSame(1, $result->getDeleted());
        $this->assertTrue($result->isCleanupDone());
        $this->assertCount(3, $this->upserted[0]);
        $this->assertSame(3, $this->flag['cities']['saved']);
        $this->assertTrue($this->flag['cities']['cleanup_done']);
    }

    public function testSmallAnswerKeepsStoredRows(): void
    {
        $this->writer->method('count')->willReturn(10);
        $this->transport->addSuccess($this->cities(1, 4));
        $this->writer->expects($this->never())->method('deleteOlderThan');
        $this->logger->expects($this->once())->method('warning');

        $result = $this->import->importCities();

        $this->assertSame(4, $result->getSaved());
        $this->assertFalse($result->isCleanupDone());
    }

    public function testEmptyAnswerDeletesNothing(): void
    {
        $this->writer->method('count')->willReturn(0);
        $this->transport->addSuccess([]);
        $this->writer->expects($this->never())->method('deleteOlderThan');

        $this->assertSame(0, $this->import->importCities()->getSaved());
    }

    public function testFailureOnALaterPageKeepsStoredRows(): void
    {
        $this->writer->method('count')->willReturn(600);
        $this->transport->addSuccess($this->cities(1, self::PAGE_SIZE));
        $this->transport->addFailure();
        $this->writer->expects($this->never())->method('deleteOlderThan');
        $this->lockManager->expects($this->once())->method('unlock');

        try {
            $this->import->importCities();
            $this->fail('No exception');
        } catch (ImportException $e) {
            $this->assertStringStartsWith('Nova Poshta directory import failed:', $e->getMessage());
        }
        $this->assertCount(self::PAGE_SIZE, $this->upserted[0]);
        $this->assertArrayHasKey('error', $this->flag['cities']);
    }

    public function testRowsWithoutRefAreSkipped(): void
    {
        $this->writer->method('count')->willReturn(0);
        $this->transport->addSuccess([['Ref' => 'a', 'Description' => 'Київ'], ['Description' => 'no ref']]);

        $this->assertSame(1, $this->import->importCities()->getSaved());
    }

    public function testWarehouseImportRecountsCityPoints(): void
    {
        $this->writer->method('count')->willReturn(0);
        $this->transport->addSuccess([['Ref' => 'w', 'CityRef' => 'c', 'Description' => 'Відділення №1']]);
        $this->writer->expects($this->once())->method('recalculateWarehouseCount');

        $this->assertSame(1, $this->import->importWarehouses()->getSaved());
        $this->assertSame('getWarehouses', $this->transport->getRequestPayload(0)['calledMethod']);
    }

    private function importWith(?LockManagerInterface $lockManager = null, ?Config $config = null): DirectoryImport
    {
        $resultFactory = $this->createMock(ImportResultInterfaceFactory::class);
        $resultFactory->method('create')
            ->willReturnCallback(static fn (array $data): ImportResult => new ImportResult(...$data));
        $flagManager = $this->createMock(FlagManager::class);
        $flagManager->method('getFlagData')->willReturnCallback(fn () => $this->flag);
        $flagManager->method('saveFlag')->willReturnCallback(function (string $code, array $data): bool {
            $this->flag = $data;

            return true;
        });

        return new DirectoryImport(
            $this->givenNovaPoshta($this->transport),
            $config ?? $this->config,
            $this->writer,
            new RowMapper(),
            $lockManager ?? $this->lockManager,
            $flagManager,
            $resultFactory,
            $this->logger,
            0.0
        );
    }

    private function cities(int $from, int $count): array
    {
        $rows = [];
        for ($i = $from; $i < $from + $count; $i++) {
            $rows[] = ['Ref' => sprintf('00000000-0000-0000-0000-%012d', $i), 'Description' => 'Місто ' . $i];
        }

        return $rows;
    }
}
