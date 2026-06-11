<?php

namespace App\Security;

use App\Entity\Utilisateur;
use App\Service\ResponsibleGamingService;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function __construct(private readonly ResponsibleGamingService $responsibleGamingService)
    {
    }

    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof Utilisateur) {
            return;
        }

        if ($user->isSuspended()) {
            throw new CustomUserMessageAccountStatusException(
                'Votre compte a été suspendu par un administrateur. Contactez le support pour plus d\'informations.'
            );
        }

        if ($this->responsibleGamingService->isSelfExcluded($user)) {
            $exclusion = $this->responsibleGamingService->getActiveSelfExclusion($user);
            $endDate = $exclusion?->getEndDate()->format('d/m/Y') ?? 'une date ultérieure';

            throw new CustomUserMessageAccountStatusException(
                sprintf('Vous êtes auto-exclu jusqu\'au %s. Connexion impossible pendant cette période.', $endDate)
            );
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
    }
}
