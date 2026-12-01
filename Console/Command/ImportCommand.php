<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Console\Command;

use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Yu\NovaPoshta\Api\Data\ImportResultInterface;
use Yu\NovaPoshta\Api\DirectoryImportInterface;

class ImportCommand extends Command
{
    private const OPTION_CITIES = 'cities';
    private const OPTION_WAREHOUSES = 'warehouses';

    public function __construct(
        private readonly DirectoryImportInterface $directoryImport,
    ) {
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('novaposhta:data:import')
            ->setDescription('Import Nova Poshta cities and points into the local directory')
            ->addOption(self::OPTION_CITIES, null, InputOption::VALUE_NONE, 'Import cities only')
            ->addOption(self::OPTION_WAREHOUSES, null, InputOption::VALUE_NONE, 'Import points only');
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $cities = (bool)$input->getOption(self::OPTION_CITIES);
        $warehouses = (bool)$input->getOption(self::OPTION_WAREHOUSES);
        if (!$cities && !$warehouses) {
            $cities = $warehouses = true;
        }

        try {
            if ($cities) {
                $this->runImport($output, 'Cities', fn (callable $progress): ImportResultInterface
                    => $this->directoryImport->importCities($progress));
            }
            if ($warehouses) {
                $this->runImport($output, 'Points', fn (callable $progress): ImportResultInterface
                    => $this->directoryImport->importWarehouses($progress));
            }
        } catch (LocalizedException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Run one import with a progress line and print its result.
     *
     * @param OutputInterface $output
     * @param string $label
     * @param callable(callable(int): void): ImportResultInterface $import
     * @return void
     */
    private function runImport(OutputInterface $output, string $label, callable $import): void
    {
        $output->writeln('<info>' . $label . '</info>');
        $bar = new ProgressBar($output);
        $result = $import(static function (int $saved) use ($bar): void {
            $bar->setProgress($saved);
        });
        $bar->finish();
        $output->writeln('');
        $output->writeln(sprintf(
            '%s: %d saved, %d deleted%s, %.1f s',
            $label,
            $result->getSaved(),
            $result->getDeleted(),
            $result->isCleanupDone() ? '' : ' (stale rows kept: the answer looked incomplete)',
            $result->getDuration()
        ));
    }
}
