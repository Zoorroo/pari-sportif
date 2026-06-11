<?php

namespace App\Enum;

enum WalletTransactionType: string
{
    case DEPOT = 'DEPOT';
    case PARI = 'PARI';
    case GAIN = 'GAIN';
    case REMBOURSEMENT = 'REMBOURSEMENT';

    public function label(): string
    {
        return match ($this) {
            self::DEPOT => 'Dépôt',
            self::PARI => 'Mise',
            self::GAIN => 'Gain',
            self::REMBOURSEMENT => 'Remboursement',
        };
    }
}
