<?php

namespace App\Service;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly WalletService $walletService,
        private readonly ResponsibleGamingService $responsibleGamingService,
    ) {
    }

    public function register(Utilisateur $user, string $plainPassword): Utilisateur
    {
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $this->entityManager->persist($user);
        $this->walletService->createWallet($user);
        $this->responsibleGamingService->createDefaultLimits($user);
        $this->entityManager->flush();

        return $user;
    }
}
