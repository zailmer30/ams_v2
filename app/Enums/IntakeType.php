<?php

namespace App\Enums;

enum IntakeType: string
{
    case GuaranteeLetter = 'GL';
    case CashAdvance = 'CA';
    case Cheque = 'Cheque';

    public function label(): string
    {
        return match ($this) {
            self::GuaranteeLetter => 'Guarantee Letter',
            self::CashAdvance => 'Cash Advance',
            self::Cheque => 'Cheque',
        };
    }
}
