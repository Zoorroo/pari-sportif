<?php

namespace App\Security\Voter;

use App\Entity\SportEvent;
use App\Enum\SportEventStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

class SportEventVoter extends Voter
{
    public const VIEW = 'SPORT_EVENT_VIEW';
    public const EDIT = 'SPORT_EVENT_EDIT';
    public const DELETE = 'SPORT_EVENT_DELETE';
    public const PUBLISH = 'SPORT_EVENT_PUBLISH';
    public const CLOSE = 'SPORT_EVENT_CLOSE';
    public const SETTLE = 'SPORT_EVENT_SETTLE';
    public const CANCEL = 'SPORT_EVENT_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::PUBLISH, self::CLOSE, self::SETTLE, self::CANCEL], true)
            && $subject instanceof SportEvent;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof UserInterface) {
            return false;
        }

        $roles = $user->getRoles();
        if (!in_array('ROLE_MANAGER', $roles, true) && !in_array('ROLE_ADMIN', $roles, true)) {
            return false;
        }

        /** @var SportEvent $event */
        $event = $subject;

        return match ($attribute) {
            self::VIEW => true,
            self::EDIT => $event->getStatus()->isEditable(),
            self::DELETE => $event->getStatus()->isDeletable(),
            self::PUBLISH => SportEventStatus::BROUILLON === $event->getStatus(),
            self::CLOSE => SportEventStatus::PUBLIE === $event->getStatus(),
            self::SETTLE => SportEventStatus::FERME === $event->getStatus(),
            self::CANCEL => in_array($event->getStatus(), [SportEventStatus::PUBLIE, SportEventStatus::FERME], true),
            default => false,
        };
    }
}
