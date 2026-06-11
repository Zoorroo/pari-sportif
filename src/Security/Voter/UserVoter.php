<?php

namespace App\Security\Voter;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class UserVoter extends Voter
{
    public const EDIT = 'USER_EDIT';
    public const SUSPEND = 'USER_SUSPEND';
    public const DELETE = 'USER_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::EDIT, self::SUSPEND, self::DELETE], true)
            && $subject instanceof Utilisateur;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $admin = $token->getUser();
        if (!$admin instanceof Utilisateur || !\in_array('ROLE_ADMIN', $admin->getRoles(), true)) {
            return false;
        }

        /** @var Utilisateur $target */
        $target = $subject;

        if (self::DELETE === $attribute || self::SUSPEND === $attribute) {
            return $target->getId() !== $admin->getId();
        }

        return true;
    }
}
