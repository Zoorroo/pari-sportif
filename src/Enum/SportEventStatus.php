<?php

namespace App\Enum;

enum SportEventStatus: string
{
    case BROUILLON = 'BROUILLON';
    case PUBLIE = 'PUBLIE';
    case FERME = 'FERME';
    case TERMINE = 'TERMINE';
    case ANNULE = 'ANNULE';

    public function label(): string
    {
        return match ($this) {
            self::BROUILLON => 'Brouillon',
            self::PUBLIE => 'Publié',
            self::FERME => 'Fermé',
            self::TERMINE => 'Terminé',
            self::ANNULE => 'Annulé',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::BROUILLON, self::PUBLIE], true);
    }

    public function isDeletable(): bool
    {
        return self::BROUILLON === $this;
    }

    public function isReadOnly(): bool
    {
        return in_array($this, [self::FERME, self::TERMINE, self::ANNULE], true);
    }
}
