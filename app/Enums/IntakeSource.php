<?php

namespace App\Enums;

enum IntakeSource: string
{
    case WalkIn = 'Walk-in';
    case Referral = 'Referral';

    public function label(): string
    {
        return match ($this) {
            self::WalkIn => 'Walk-in',
            self::Referral => 'Referral',
        };
    }
}
