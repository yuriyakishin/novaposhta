<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Console\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Yu\NovaPoshta\Api\TrackingUpdaterInterface;

class TrackingCommand extends Command
{
    public function __construct(
        private readonly TrackingUpdaterInterface $trackingUpdater,
    ) {
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('novaposhta:tracking:update')
            ->setDescription('Update the status of Nova Poshta waybills that are still being tracked');
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $checked = $this->trackingUpdater->updatePending();
        $output->writeln(sprintf('Waybills checked: %d. Details: var/log/yu_novaposhta.log', $checked));

        return Command::SUCCESS;
    }
}
