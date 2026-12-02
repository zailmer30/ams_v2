<?php

namespace App\Services\Intakes;

use App\Models\Intake;
use App\Models\Payee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Expands an assistance problem_presented template the way the old AMS
 * IntakeService::formatAssessment did: $gender, $relationship, $bill, the
 * medicine `|or|` marker, and the extra details tokens used in printouts.
 *
 * Gender wording is the old possessive his/her (not him/her). Relationship
 * is the beneficiary's relationship, or `self` when beneficiary_id is null.
 * $bill is Number::currency(..., 'PHP') — ₱12,345.00 with the default locale.
 */
class AssessmentText
{
    public function forIntake(Intake $intake): string
    {
        $intake->loadMissing(['client', 'beneficiary', 'assistance', 'payee']);

        $template = $intake->assistance->problem_presented;

        if ($template === '') {
            return '';
        }

        return $this->expand($template, $intake);
    }

    public function expand(string $template, Intake $intake): string
    {
        $clientIsBeneficiary = $intake->beneficiary_id === null;
        $details = is_array($intake->details) ? $intake->details : [];

        if ($intake->assistance->description === 'medicine') {
            $template = $this->expandMedicineMarker($template, $clientIsBeneficiary);
        }

        $template = $this->replaceGender($template, $this->gender($intake, $clientIsBeneficiary));
        $template = $this->replaceToken($template, '$relationship', $this->relationship($intake, $clientIsBeneficiary));
        $template = $this->replaceLocation($template, $intake, $details);
        $template = $this->replaceDetail($template, $details, 'illness', '$illness');
        $template = $this->replaceBill($template, $intake, $details);
        $template = $this->replaceDetail($template, $details, 'procedure', '$procedure');
        $template = $this->replaceFormattedDate($template, $details, 'date', '$date');
        $template = $this->replaceFormattedDate($template, $details, 'to', '$to');
        $template = $this->replaceDetail($template, $details, 'items', '$items');
        $template = $this->replaceDetail($template, $details, 'deceased', '$deceased');
        $template = $this->replaceDetail($template, $details, 'reason', '$reason');
        $template = $this->replaceFormattedTime($template, $details);
        $template = $this->replaceDetail($template, $details, 'cause', '$cause');

        return $template;
    }

    private function expandMedicineMarker(string $template, bool $clientIsBeneficiary): string
    {
        $replacement = $clientIsBeneficiary
            ? 'for $gender maintenance'
            : 'for the maintenance of $gender $relationship';

        return Str::replace('|or|', $replacement, $template);
    }

    private function gender(Intake $intake, bool $clientIsBeneficiary): string
    {
        if ($clientIsBeneficiary) {
            return $intake->client->gender;
        }

        return $intake->beneficiary->gender;
    }

    private function relationship(Intake $intake, bool $clientIsBeneficiary): string
    {
        if ($clientIsBeneficiary) {
            return 'self';
        }

        return $intake->beneficiary->relationship;
    }

    private function replaceGender(string $template, string $gender): string
    {
        $word = $gender === 'male' ? 'his' : 'her';

        return Str::replace('$gender', $word, $template);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function replaceLocation(string $template, Intake $intake, array $details): string
    {
        $name = $intake->payee?->name;

        if ($name === null && array_key_exists('payee', $details) && $details['payee'] !== null && $details['payee'] !== '') {
            $payee = $details['payee'];

            if (is_string($payee) && Str::isUlid($payee)) {
                $name = Payee::query()->find(strtolower($payee))?->name;
            } elseif (is_string($payee)) {
                $name = $payee;
            }
        }

        if (! is_string($name) || $name === '') {
            return $template;
        }

        return Str::replace('$location', $name, $template);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function replaceBill(string $template, Intake $intake, array $details): string
    {
        $bill = $details['bill'] ?? $intake->assistance_amount;

        if ($bill === null || $bill === '') {
            return $template;
        }

        if (! is_numeric($bill)) {
            return $template;
        }

        $formatted = Number::currency((float) $bill, 'PHP');

        if (! is_string($formatted)) {
            $formatted = 'PHP '.number_format((float) $bill, 2, '.', ',');
        }

        return Str::replace('$bill', $formatted, $template);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function replaceDetail(string $template, array $details, string $key, string $token): string
    {
        if (! array_key_exists($key, $details) || $details[$key] === null || $details[$key] === '') {
            return $template;
        }

        if (! is_scalar($details[$key])) {
            return $template;
        }

        return Str::replace($token, (string) $details[$key], $template);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function replaceFormattedDate(string $template, array $details, string $key, string $token): string
    {
        if (! array_key_exists($key, $details) || $details[$key] === null || $details[$key] === '') {
            return $template;
        }

        if (! is_string($details[$key]) && ! is_numeric($details[$key])) {
            return $template;
        }

        return Str::replace($token, Carbon::parse((string) $details[$key])->format('F j, Y'), $template);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function replaceFormattedTime(string $template, array $details): string
    {
        if (! array_key_exists('time', $details) || $details['time'] === null || $details['time'] === '') {
            return $template;
        }

        if (! is_string($details['time']) && ! is_numeric($details['time'])) {
            return $template;
        }

        return Str::replace('$time', Carbon::parse((string) $details['time'])->format('h:i A'), $template);
    }

    private function replaceToken(string $template, string $token, string $value): string
    {
        return Str::replace($token, $value, $template);
    }
}
