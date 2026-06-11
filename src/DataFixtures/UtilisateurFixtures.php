<?php

namespace App\DataFixtures;

use App\Entity\GamingLimits;
use App\Entity\Utilisateur;
use App\Entity\Wallet;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UtilisateurFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = $this->createUser(
            'admin@paribet.fr',
            'Admin',
            'Paris Sportifs',
            ['ROLE_ADMIN'],
            'admin123',
            new \DateTimeImmutable('1985-03-15'),
        );
        $manager->persist($admin);
        $manager->persist($this->createWallet($admin));
        $manager->persist($this->createLimits($admin, '500.00', '2000.00', '200.00', '1000.00'));
        $this->addReference('admin-user', $admin);

        $managerUser = $this->createUser(
            'manager@paribet.fr',
            'Marie',
            'Manager',
            ['ROLE_MANAGER'],
            'manager123',
            new \DateTimeImmutable('1990-07-22'),
        );
        $manager->persist($managerUser);
        $manager->persist($this->createWallet($managerUser));
        $manager->persist($this->createLimits($managerUser));
        $this->addReference('manager-user', $managerUser);

        $user = $this->createUser(
            'user@paribet.fr',
            'Jean',
            'Joueur',
            ['ROLE_USER'],
            'user123',
            new \DateTimeImmutable('2000-01-10'),
        );
        $manager->persist($user);
        $manager->persist($this->createWallet($user));
        $manager->persist($this->createLimits($user, '100.00', '500.00', '50.00', '250.00'));
        $this->addReference('user-1', $user);

        $suspended = $this->createUser(
            'suspended@paribet.fr',
            'Paul',
            'Suspendu',
            ['ROLE_USER'],
            'user123',
            new \DateTimeImmutable('1995-05-20'),
        );
        $suspended->setIsSuspended(true);
        $manager->persist($suspended);
        $manager->persist($this->createWallet($suspended));
        $manager->persist($this->createLimits($suspended));
        $this->addReference('user-suspended', $suspended);

        $manager->flush();
    }

    /** @param list<string> $roles */
    private function createUser(
        string $email,
        string $firstname,
        string $lastname,
        array $roles,
        string $plainPassword,
        \DateTimeImmutable $dateOfBirth,
    ): Utilisateur {
        $user = new Utilisateur();
        $user->setEmail($email);
        $user->setFirstname($firstname);
        $user->setLastname($lastname);
        $user->setDateOfBirth($dateOfBirth);
        $user->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->setIsVerified(true);

        return $user;
    }

    private function createWallet(Utilisateur $user): Wallet
    {
        $wallet = new Wallet();
        $wallet->setOwner($user);
        $wallet->setBalance('0.00');
        $user->setWallet($wallet);

        return $wallet;
    }

    private function createLimits(
        Utilisateur $user,
        ?string $dailyDeposit = null,
        ?string $weeklyDeposit = null,
        ?string $dailyBet = null,
        ?string $weeklyBet = null,
    ): GamingLimits {
        $limits = new GamingLimits();
        $limits->setOwner($user);
        $limits->setDailyDepositLimit($dailyDeposit);
        $limits->setWeeklyDepositLimit($weeklyDeposit);
        $limits->setDailyBetLimit($dailyBet);
        $limits->setWeeklyBetLimit($weeklyBet);
        $user->setGamingLimits($limits);

        return $limits;
    }
}
