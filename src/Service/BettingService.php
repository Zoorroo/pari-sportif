<?php

namespace App\Service;

use App\Entity\Bet;
use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Entity\Utilisateur;
use App\Enum\BetStatus;
use App\Enum\SportEventStatus;
use App\Enum\WalletTransactionType;
use App\Repository\BetRepository;
use Doctrine\ORM\EntityManagerInterface;

class BettingService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WalletService $walletService,
        private readonly ResponsibleGamingService $responsibleGamingService,
        private readonly OddsCalculatorService $oddsCalculatorService,
        private readonly BetRepository $betRepository,
    ) {
    }

    public function placeBet(Utilisateur $user, SportEvent $event, Outcome $outcome, string $amount): Bet
    {
        $this->assertBetAllowed($user, $event, $outcome, $amount);

        $bet = new Bet();
        $bet->setUser($user);
        $bet->setSportEvent($event);
        $bet->setOutcome($outcome);
        $bet->setAmount($amount);
        $bet->setLockedOdds($outcome->getCurrentOdds());
        $bet->setStatus(BetStatus::EN_ATTENTE);

        $this->entityManager->persist($bet);
        $this->walletService->debitForBet($user, $amount);
        $this->entityManager->flush();

        $this->oddsCalculatorService->recalculate($event);

        return $bet;
    }

    private function assertBetAllowed(Utilisateur $user, SportEvent $event, Outcome $outcome, string $amount): void
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw new \InvalidArgumentException('Le montant de la mise doit être strictement supérieur à 0 €.');
        }

        if (SportEventStatus::PUBLIE !== $event->getStatus()) {
            throw new \InvalidArgumentException('Les paris ne sont pas ouverts sur cet événement.');
        }

        if ($event->getStartDate() <= new \DateTimeImmutable()) {
            throw new \InvalidArgumentException('La date de début du match est dépassée. Les paris sont fermés.');
        }

        if ($outcome->getSportEvent()?->getId() !== $event->getId()) {
            throw new \InvalidArgumentException('Cette issue n\'appartient pas à l\'événement sélectionné.');
        }

        if ($this->responsibleGamingService->isSelfExcluded($user)) {
            throw new \InvalidArgumentException('Vous êtes actuellement auto-exclu et ne pouvez pas placer de paris.');
        }

        $balance = $this->walletService->getBalance($user);
        if (bccomp($balance, $amount, 2) < 0) {
            throw new \InvalidArgumentException('Solde insuffisant pour couvrir cette mise.');
        }

        $this->responsibleGamingService->assertCanBet($user, $amount);
    }

    public function settleEvent(SportEvent $event, Outcome $winningOutcome): int
    {
        if (SportEventStatus::FERME !== $event->getStatus()) {
            throw new \InvalidArgumentException('Seuls les événements fermés peuvent être clôturés.');
        }

        if ($winningOutcome->getSportEvent()?->getId() !== $event->getId()) {
            throw new \InvalidArgumentException('L\'issue gagnante n\'appartient pas à cet événement.');
        }

        $settled = 0;
        foreach ($this->betRepository->findPendingByEvent($event) as $bet) {
            if ($bet->getOutcome()?->getId() === $winningOutcome->getId()) {
                $bet->setStatus(BetStatus::GAGNE);
                $payout = bcmul($bet->getAmount(), $bet->getLockedOdds(), 2);
                $this->walletService->credit($bet->getUser(), $payout, WalletTransactionType::GAIN);
            } else {
                $bet->setStatus(BetStatus::PERDU);
            }
            ++$settled;
        }

        $event->setStatus(SportEventStatus::TERMINE);
        $this->entityManager->flush();

        return $settled;
    }

    public function cancelEventBets(SportEvent $event): int
    {
        if (!in_array($event->getStatus(), [SportEventStatus::PUBLIE, SportEventStatus::FERME], true)) {
            throw new \InvalidArgumentException('Cet événement ne peut pas être annulé.');
        }

        $cancelled = 0;
        foreach ($this->betRepository->findPendingByEvent($event) as $bet) {
            $bet->setStatus(BetStatus::ANNULE);
            $this->walletService->credit($bet->getUser(), $bet->getAmount(), WalletTransactionType::REMBOURSEMENT);
            ++$cancelled;
        }

        $event->setStatus(SportEventStatus::ANNULE);
        $this->entityManager->flush();

        return $cancelled;
    }
}
