<?php

namespace App\Enums;

enum IntakeStatus: string
{
    case Draft = 'draft';
    case ForReview = 'for_review';
    case Approved = 'approved';
    case Returned = 'returned';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::ForReview => 'For review',
            self::Approved => 'Approved',
            self::Returned => 'Returned',
            self::Released => 'Released',
        };
    }
}
