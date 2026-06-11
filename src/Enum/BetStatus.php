<?php

namespace App\Enum;

enum BetStatus: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case GAGNE = 'GAGNE';
    case PERDU = 'PERDU';
    case ANNULE = 'ANNULE';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::GAGNE => 'Gagné',
            self::PERDU => 'Perdu',
            self::ANNULE => 'Annulé',
        };
    }
}
