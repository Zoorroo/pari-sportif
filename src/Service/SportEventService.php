<?php

namespace App\Service;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Enum\SportEventStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SportEventService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BettingService $bettingService,
        private readonly SportEventImageService $imageService,
    ) {
    }

    public function save(SportEvent $event, ?UploadedFile $imageFile = null): void
    {
        if (SportEventStatus::BROUILLON !== $event->getStatus() && !$event->getStatus()->isEditable()) {
            throw new \InvalidArgumentException('Cet événement ne peut plus être modifié.');
        }

        foreach ($event->getOutcomes() as $outcome) {
            if (!$outcome->getCurrentOdds()) {
                $outcome->setCurrentOdds(Outcome::DEFAULT_ODDS);
            }
        }

        if (null !== $imageFile) {
            $this->imageService->upload($event, $imageFile);
        }

        $this->entityManager->persist($event);
        $this->entityManager->flush();
    }

    public function create(SportEvent $event, ?UploadedFile $imageFile = null): void
    {
        $event->setStatus(SportEventStatus::BROUILLON);

        foreach ($event->getOutcomes() as $outcome) {
            if (!$outcome->getCurrentOdds()) {
                $outcome->setCurrentOdds(Outcome::DEFAULT_ODDS);
            }
        }

        if (null !== $imageFile) {
            $this->imageService->upload($event, $imageFile);
        }

        $this->entityManager->persist($event);
        $this->entityManager->flush();
    }

    public function publish(SportEvent $event): void
    {
        if (SportEventStatus::BROUILLON !== $event->getStatus()) {
            throw new \InvalidArgumentException('Seuls les événements en brouillon peuvent être publiés.');
        }

        if ($event->getOutcomes()->isEmpty()) {
            throw new \InvalidArgumentException('L\'événement doit posséder au moins une issue avant publication.');
        }

        $event->setStatus(SportEventStatus::PUBLIE);
        $this->entityManager->flush();
    }

    public function close(SportEvent $event): void
    {
        if (SportEventStatus::PUBLIE !== $event->getStatus()) {
            throw new \InvalidArgumentException('Seuls les événements publiés peuvent être fermés aux paris.');
        }

        $event->setStatus(SportEventStatus::FERME);
        $this->entityManager->flush();
    }

    public function delete(SportEvent $event): void
    {
        if (!$event->getStatus()->isDeletable()) {
            throw new \InvalidArgumentException('La suppression n\'est autorisée que pour les événements en brouillon.');
        }

        $this->imageService->removeImage($event);
        $this->entityManager->remove($event);
        $this->entityManager->flush();
    }

    public function settle(SportEvent $event, Outcome $winningOutcome): int
    {
        return $this->bettingService->settleEvent($event, $winningOutcome);
    }

    public function cancel(SportEvent $event): int
    {
        return $this->bettingService->cancelEventBets($event);
    }
}
