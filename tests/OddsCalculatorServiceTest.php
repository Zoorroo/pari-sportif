<?php

namespace App\Tests\Service;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Repository\BetRepository;
use App\Service\OddsCalculatorService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class OddsCalculatorServiceTest extends TestCase
{
    public function testRecalculateSetsOddsFromTotals(): void
    {
        $event = new SportEvent();
        $outcome = (new Outcome())->setLabel('A gagne');
        $event->addOutcome($outcome);

        $betRepository = $this->createStub(BetRepository::class);
        $betRepository->method('sumAmountByEvent')->willReturn('100.00');
        $betRepository->method('sumAmountByOutcome')->willReturn('50.00');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $service = new OddsCalculatorService($betRepository, $entityManager);
        $service->recalculate($event);

        $this->assertSame('2.00', $outcome->getCurrentOdds());
    }

    public function testRecalculateUsesMaxOddsWhenOutcomeHasNoBets(): void
    {
        $event = new SportEvent();
        $outcome = (new Outcome())->setLabel('B gagne');
        $event->addOutcome($outcome);

        $betRepository = $this->createStub(BetRepository::class);
        $betRepository->method('sumAmountByEvent')->willReturn('100.00');
        $betRepository->method('sumAmountByOutcome')->willReturn('0.00');

        $entityManager = $this->createStub(EntityManagerInterface::class);

        $service = new OddsCalculatorService($betRepository, $entityManager);
        $service->recalculate($event);

        $this->assertSame(Outcome::MAX_ODDS, $outcome->getCurrentOdds());
    }
}
