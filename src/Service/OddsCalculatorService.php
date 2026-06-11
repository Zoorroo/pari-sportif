<?php

namespace App\Service;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Repository\BetRepository;
use Doctrine\ORM\EntityManagerInterface;

class OddsCalculatorService
{
    public function __construct(
        private readonly BetRepository $betRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function recalculate(SportEvent $event): void
    {
        $totalEvent = $this->betRepository->sumAmountByEvent($event);

        if (bccomp($totalEvent, '0', 2) <= 0) {
            return;
        }

        foreach ($event->getOutcomes() as $outcome) {
            $outcome->setCurrentOdds($this->calculateOddsForOutcome($outcome, $totalEvent));
        }

        $this->entityManager->flush();
    }

    private function calculateOddsForOutcome(Outcome $outcome, string $totalEvent): string
    {
        $totalIssue = $this->betRepository->sumAmountByOutcome($outcome);

        if (bccomp($totalIssue, '0', 2) <= 0) {
            return Outcome::MAX_ODDS;
        }

        $odds = bcdiv($totalEvent, $totalIssue, 4);

        return $this->clampOdds($odds);
    }

    private function clampOdds(string $odds): string
    {
        if (bccomp($odds, Outcome::MIN_ODDS, 4) < 0) {
            return Outcome::MIN_ODDS;
        }

        if (bccomp($odds, Outcome::MAX_ODDS, 4) > 0) {
            return Outcome::MAX_ODDS;
        }

        return number_format((float) $odds, 2, '.', '');
    }
}
