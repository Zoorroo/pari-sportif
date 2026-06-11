<?php

namespace App\DTO;

use App\Entity\Outcome;

final class OutcomeApiDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $label,
        public readonly string $currentOdds,
    ) {
    }

    public static function fromEntity(Outcome $outcome): self
    {
        return new self(
            id: (int) $outcome->getId(),
            label: (string) $outcome->getLabel(),
            currentOdds: $outcome->getCurrentOdds(),
        );
    }

    /** @return array{id: int, label: string, currentOdds: string} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'currentOdds' => $this->currentOdds,
        ];
    }
}
