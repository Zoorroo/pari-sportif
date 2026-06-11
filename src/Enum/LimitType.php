<?php

namespace App\Enum;

enum LimitType: string
{
    case DAILY_DEPOSIT = 'daily_deposit';
    case WEEKLY_DEPOSIT = 'weekly_deposit';
    case DAILY_BET = 'daily_bet';
    case WEEKLY_BET = 'weekly_bet';

    public function label(): string
    {
        return match ($this) {
            self::DAILY_DEPOSIT => 'Plafond de dépôt quotidien',
            self::WEEKLY_DEPOSIT => 'Plafond de dépôt hebdomadaire',
            self::DAILY_BET => 'Plafond de mise quotidien',
            self::WEEKLY_BET => 'Plafond de mise hebdomadaire',
        };
    }
}
