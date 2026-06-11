<?php

namespace App\DataFixtures;

use App\Entity\Bet;
use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Entity\Utilisateur;
use App\Entity\WalletTransaction;
use App\Enum\BetStatus;
use App\Enum\WalletTransactionType;
use App\Service\OddsCalculatorService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class BetFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(private readonly OddsCalculatorService $oddsCalculator)
    {
    }

    public function getDependencies(): array
    {
        return [
            SportEventFixtures::class,
            UtilisateurFixtures::class,
            WalletFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Utilisateur $user */
        $user = $this->getReference('user-1', Utilisateur::class);
        /** @var SportEvent $published */
        $published = $this->getReference('event-published', SportEvent::class);
        /** @var SportEvent $terminated */
        $terminated = $this->getReference('event-terminated', SportEvent::class);

        $wallet = $user->getWallet();
        if (!$wallet) {
            return;
        }

        $publishedOutcome = $published->getOutcomes()->first();
        if ($publishedOutcome instanceof Outcome) {
            $this->createPendingBet($user, $published, $publishedOutcome, '20.00', '1.50', $wallet, $manager);
            $this->oddsCalculator->recalculate($published);
        }

        $terminatedOutcomes = $terminated->getOutcomes()->getValues();
        if (isset($terminatedOutcomes[2], $terminatedOutcomes[0])) {
            $this->createSettledBet(
                $user,
                $terminated,
                $terminatedOutcomes[2],
                '10.00',
                '1.80',
                BetStatus::GAGNE,
                $wallet,
                $manager,
            );
            $this->createSettledBet(
                $user,
                $terminated,
                $terminatedOutcomes[0],
                '15.00',
                '2.50',
                BetStatus::PERDU,
                $wallet,
                $manager,
            );
        }

        $manager->flush();
    }

    private function createPendingBet(
        Utilisateur $user,
        SportEvent $event,
        Outcome $outcome,
        string $amount,
        string $lockedOdds,
        \App\Entity\Wallet $wallet,
        ObjectManager $manager,
    ): void {
        $bet = new Bet();
        $bet->setUser($user);
        $bet->setSportEvent($event);
        $bet->setOutcome($outcome);
        $bet->setAmount($amount);
        $bet->setLockedOdds($lockedOdds);
        $bet->setStatus(BetStatus::EN_ATTENTE);
        $manager->persist($bet);

        $wallet->setBalance(bcsub($wallet->getBalance(), $amount, 2));
        $this->addTransaction($wallet, WalletTransactionType::PARI, $amount, $manager);
    }

    private function createSettledBet(
        Utilisateur $user,
        SportEvent $event,
        Outcome $outcome,
        string $amount,
        string $lockedOdds,
        BetStatus $status,
        \App\Entity\Wallet $wallet,
        ObjectManager $manager,
    ): void {
        $bet = new Bet();
        $bet->setUser($user);
        $bet->setSportEvent($event);
        $bet->setOutcome($outcome);
        $bet->setAmount($amount);
        $bet->setLockedOdds($lockedOdds);
        $bet->setStatus($status);
        $manager->persist($bet);

        $wallet->setBalance(bcsub($wallet->getBalance(), $amount, 2));
        $this->addTransaction($wallet, WalletTransactionType::PARI, $amount, $manager);

        if (BetStatus::GAGNE === $status) {
            $payout = bcmul($amount, $lockedOdds, 2);
            $wallet->setBalance(bcadd($wallet->getBalance(), $payout, 2));
            $this->addTransaction($wallet, WalletTransactionType::GAIN, $payout, $manager);
        }
    }

    private function addTransaction(
        \App\Entity\Wallet $wallet,
        WalletTransactionType $type,
        string $amount,
        ObjectManager $manager,
    ): void {
        $transaction = new WalletTransaction();
        $transaction->setType($type);
        $transaction->setAmount($amount);
        $wallet->addTransaction($transaction);
        $manager->persist($transaction);
    }
}
