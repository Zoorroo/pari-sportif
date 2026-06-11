<?php

namespace App\DataFixtures;

use App\Entity\Utilisateur;
use App\Entity\WalletTransaction;
use App\Enum\WalletTransactionType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class WalletFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [UtilisateurFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Utilisateur $user */
        $user = $this->getReference('user-1', Utilisateur::class);
        $this->addDeposit($user, '100.00', $manager);

        /** @var Utilisateur $admin */
        $admin = $this->getReference('admin-user', Utilisateur::class);
        $this->addDeposit($admin, '1000.00', $manager);

        $manager->flush();
    }

    private function addDeposit(Utilisateur $user, string $amount, ObjectManager $manager): void
    {
        $wallet = $user->getWallet();
        if (!$wallet) {
            return;
        }

        $wallet->setBalance($amount);

        $transaction = new WalletTransaction();
        $transaction->setType(WalletTransactionType::DEPOT);
        $transaction->setAmount($amount);
        $wallet->addTransaction($transaction);
        $manager->persist($transaction);
    }
}
