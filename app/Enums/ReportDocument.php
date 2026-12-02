<?php

namespace App\Enums;

enum ReportDocument: string
{
    case Intake = 'intake';
    case Guarantee = 'guarantee';
    case Certificate = 'certificate';
    case Cash = 'cash';
    case Obr = 'obr';
    case Composite = 'composite';

    public function label(): string
    {
        return match ($this) {
            self::Intake => 'General Intake Sheet',
            self::Guarantee => 'Guarantee Letter',
            self::Certificate => 'Certificate of Eligibility',
            self::Cash => 'Cash Assistance',
            self::Obr => 'Obligation Request',
            self::Composite => 'Composite packet',
        };
    }
}
