<?php

namespace App\Enums;

use App\Models\Intake;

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

    /**
     * Documents that release money print only after approval. The intake
     * sheet prints for any submitted intake.
     */
    public function needsApproval(): bool
    {
        return $this !== self::Intake;
    }

    /**
     * Pages in print order. The composite follows the old packet: GL prints
     * the guarantee letter, CA the cash form and certificate, anything else
     * the OBR, and every packet ends with the intake sheet.
     *
     * @return list<self>
     */
    public function pages(?IntakeType $type): array
    {
        if ($this !== self::Composite) {
            return [$this];
        }

        return [...self::forType($type), self::Intake];
    }

    /**
     * Blade views under resources/views/pdf/documents, one per printed sheet.
     *
     * @return list<string>
     */
    public function views(?IntakeType $type): array
    {
        $views = [];

        foreach ($this->pages($type) as $page) {
            $views = [...$views, ...match ($page) {
                self::Obr => ['obr', 'disbursement'],
                default => [$page->value],
            }];
        }

        return $views;
    }

    /**
     * @return list<self>
     */
    public static function forType(?IntakeType $type): array
    {
        return match ($type) {
            IntakeType::GuaranteeLetter => [self::Guarantee],
            IntakeType::CashAdvance => [self::Cash, self::Certificate],
            default => [self::Obr],
        };
    }

    public function appliesTo(Intake $intake): bool
    {
        if ($intake->status === IntakeStatus::Draft) {
            return false;
        }

        if ($this->needsApproval() && ! in_array($intake->status, [IntakeStatus::Approved, IntakeStatus::Released], true)) {
            return false;
        }

        if ($this === self::Intake || $this === self::Composite) {
            return true;
        }

        return in_array($this, self::forType($intake->intake_type), true);
    }

    /**
     * @return list<self>
     */
    public static function available(Intake $intake): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $document): bool => $document->appliesTo($intake),
        ));
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public static function options(?Intake $intake = null): array
    {
        return array_map(
            fn (self $document): array => ['key' => $document->value, 'label' => $document->label()],
            $intake instanceof Intake ? self::available($intake) : self::cases(),
        );
    }
}
