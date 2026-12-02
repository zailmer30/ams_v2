<?php

namespace App\Services\Intakes;

use App\Models\Assistance;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\Intake;
use App\Models\Payee;
use Illuminate\Support\Str;

/**
 * Runs AssessmentText against an unsaved intake so the review step can
 * preview the paragraph before submit.
 */
class IntakeAssessmentPreview
{
    public function __construct(private AssessmentText $assessment) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function fromInput(array $input): string
    {
        $assistanceId = $input['assistance_id'] ?? null;

        if (! is_string($assistanceId) || ! Str::isUlid($assistanceId)) {
            return '';
        }

        $assistance = Assistance::query()->find(strtolower($assistanceId));

        if (! $assistance instanceof Assistance || $assistance->problem_presented === '') {
            return '';
        }

        $clientIsBeneficiary = filter_var($input['client_is_beneficiary'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $client = new Client;
        $client->gender = is_string($input['client_gender'] ?? null) ? $input['client_gender'] : '';

        $intake = new Intake;
        $intake->assistance_id = $assistance->id;
        $intake->assistance_amount = is_numeric($input['assistance_amount'] ?? null)
            ? (string) $input['assistance_amount']
            : null;
        $intake->setRelation('assistance', $assistance);
        $intake->setRelation('client', $client);

        $details = is_array($input['details'] ?? null) ? $input['details'] : [];

        if (isset($details['bill']) && is_string($details['bill'])) {
            $details['bill'] = str_replace([',', '₱', ' '], '', $details['bill']);
        }

        $intake->details = $details;

        if ($clientIsBeneficiary) {
            $intake->beneficiary_id = null;
        } else {
            $beneficiary = new Beneficiary;
            $beneficiary->gender = is_string($input['beneficiary_gender'] ?? null) ? $input['beneficiary_gender'] : '';
            $beneficiary->relationship = is_string($input['client_relationship'] ?? null) ? $input['client_relationship'] : '';
            // Stand-in id: this intake is unsaved, and a null id means the client is the beneficiary.
            $intake->beneficiary_id = (string) Str::ulid();
            $intake->setRelation('beneficiary', $beneficiary);
        }

        $payeeId = $input['payee_id'] ?? null;

        if (is_string($payeeId) && Str::isUlid($payeeId)) {
            $payee = Payee::query()->find(strtolower($payeeId));

            if ($payee instanceof Payee) {
                $intake->setRelation('payee', $payee);
            }
        }

        return $this->assessment->forIntake($intake);
    }
}
