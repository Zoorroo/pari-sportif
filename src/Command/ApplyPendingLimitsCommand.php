<?php

namespace App\Command;

use App\Service\ResponsibleGamingService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:limits:apply-pending',
    description: 'Applique les hausses de plafonds de jeu arrivées à échéance (délai 48 h)',
)]
class ApplyPendingLimitsCommand extends Command
{
    public function __construct(private readonly ResponsibleGamingService $responsibleGamingService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->responsibleGamingService->applyPendingLimits();
        $output->writeln(sprintf('%d demande(s) de hausse de plafond appliquée(s).', $count));

        return Command::SUCCESS;
    }
}
