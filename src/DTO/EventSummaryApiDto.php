<?php

namespace App\DTO;

use App\Entity\SportEvent;

final class EventSummaryApiDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $sport,
        public readonly string $participants,
        public readonly string $startDate,
        public readonly string $status,
    ) {
    }

    public static function fromEntity(SportEvent $event): self
    {
        return new self(
            id: (int) $event->getId(),
            name: (string) $event->getName(),
            sport: (string) $event->getSport(),
            participants: (string) $event->getParticipants(),
            startDate: $event->getStartDate()?->format(\DateTimeInterface::ATOM) ?? '',
            status: $event->getStatus()->value,
        );
    }

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sport' => $this->sport,
            'participants' => $this->participants,
            'startDate' => $this->startDate,
            'status' => $this->status,
        ];
    }
}
