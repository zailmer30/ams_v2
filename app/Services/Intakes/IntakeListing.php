<?php

namespace App\Services\Intakes;

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Enums\ReportDocument;
use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\IntakeStatusHistory;
use App\Models\Municipality;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntakeListing
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return list<string>
     */
    public function relations(): array
    {
        return [
            'client',
            'beneficiary',
            'assistance',
            'fundSource',
            'barangay.municipality',
        ];
    }

    /**
     * @param  Builder<Intake>  $query
     * @return Builder<Intake>
     */
    public function decorate(Builder $query): Builder
    {
        return $query->with($this->relations())->addSelect([
            'return_remark' => IntakeStatusHistory::query()
                ->select('remark')
                ->whereColumn('intake_status_histories.intake_id', 'intakes.id')
                ->where('to_status', IntakeStatus::Returned->value)
                ->orderByDesc('intake_status_histories.id')
                ->limit(1),
        ]);
    }

    /**
     * Counts ignore the status tab and follow the other filters.
     *
     * @param  Builder<Intake>  $query
     * @return array{all: int, draft: int, for_review: int, approved: int, released: int, returned: int}
     */
    public function tabCounts(Builder $query): array
    {
        $counts = [
            'all' => 0,
            'draft' => 0,
            'for_review' => 0,
            'approved' => 0,
            'released' => 0,
            'returned' => 0,
        ];

        $grouped = (clone $query)
            ->reorder()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->get();

        foreach ($grouped as $row) {
            $aggregate = (int) $row->getAttribute('aggregate');

            match ($row->status) {
                IntakeStatus::Draft => $counts['draft'] = $aggregate,
                IntakeStatus::ForReview => $counts['for_review'] = $aggregate,
                IntakeStatus::Approved => $counts['approved'] = $aggregate,
                IntakeStatus::Released => $counts['released'] = $aggregate,
                IntakeStatus::Returned => $counts['returned'] = $aggregate,
            };

            $counts['all'] += $aggregate;
        }

        return $counts;
    }

    /**
     * @return array{
     *     types: list<array{value: string, label: string}>,
     *     municipalities: list<array{id: string, name: string}>,
     *     fund_sources: list<array{id: string, title: string}>
     * }
     */
    public function options(): array
    {
        $types = [];

        foreach (IntakeType::cases() as $type) {
            $types[] = [
                'value' => $type->value,
                'label' => $type->label(),
            ];
        }

        $municipalities = [];

        foreach (Municipality::query()->orderBy('name')->get(['id', 'name']) as $municipality) {
            $municipalities[] = [
                'id' => $municipality->id,
                'name' => $municipality->name,
            ];
        }

        $fundSources = [];

        foreach (FundSource::query()->orderBy('title')->get(['id', 'title']) as $fundSource) {
            $fundSources[] = [
                'id' => $fundSource->id,
                'title' => $fundSource->title,
            ];
        }

        return [
            'types' => $types,
            'municipalities' => $municipalities,
            'fund_sources' => $fundSources,
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     control_number: string|null,
     *     client_name: string,
     *     client_place: string|null,
     *     beneficiary_name: string,
     *     assistance: string|null,
     *     amount: string|null,
     *     type: string|null,
     *     status: string,
     *     encoded_at: string,
     *     remark: string|null,
     *     documents: list<array{key: string, label: string}>
     * }
     */
    public function row(Intake $intake): array
    {
        $remark = $intake->getAttribute('return_remark');

        return [
            'id' => $intake->id,
            'control_number' => $intake->control_number,
            'client_name' => $this->clientName($intake),
            'client_place' => $this->place($intake),
            'beneficiary_name' => $this->beneficiaryName($intake),
            'assistance' => $intake->assistance instanceof Assistance ? $intake->assistance->name : null,
            'amount' => $intake->assistance_amount,
            'type' => $intake->intake_type?->label(),
            'status' => $intake->status->label(),
            'encoded_at' => $this->encodedAt($intake),
            'remark' => $intake->status === IntakeStatus::Returned && is_string($remark) && $remark !== ''
                ? $remark
                : null,
            'documents' => ReportDocument::options($intake),
        ];
    }

    /**
     * @param  Builder<Intake>  $query
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $ids
     */
    public function download(Builder $query, User $actor, array $filters, array $ids): StreamedResponse
    {
        $count = (clone $query)->count();

        $this->audit->log('intake.exported', $actor, null, [
            'filters' => $filters,
            'ids' => $ids,
            'count' => $count,
        ], $actor);

        $export = (clone $query)->with($this->relations());
        $timezone = $this->timezone();
        $filename = 'intakes-'.now()->timezone($timezone)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($export): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Control number',
                'Client',
                'Beneficiary',
                'Municipality',
                'Barangay',
                'Assistance',
                'Amount',
                'Type',
                'Status',
                'Fund source',
                'Encoded at',
            ]);

            foreach ($export->lazy(200) as $intake) {
                fputcsv($handle, $this->csvLine($intake));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return list<string>
     */
    private function csvLine(Intake $intake): array
    {
        $barangay = $intake->barangay;
        $municipality = $barangay instanceof Barangay ? $barangay->municipality : null;

        return [
            $this->cell($intake->control_number),
            $this->cell($this->clientName($intake)),
            $this->cell($this->beneficiaryName($intake)),
            $this->cell($municipality instanceof Municipality ? $municipality->name : null),
            $this->cell($barangay instanceof Barangay ? $barangay->name : null),
            $this->cell($intake->assistance instanceof Assistance ? $intake->assistance->name : null),
            $this->cell($intake->assistance_amount),
            $this->cell($intake->intake_type?->label()),
            $this->cell($intake->status->label()),
            $this->cell($intake->fundSource instanceof FundSource ? $intake->fundSource->title : null),
            $this->cell($intake->created_at?->timezone($this->timezone())->format('Y-m-d H:i')),
        ];
    }

    private function clientName(Intake $intake): string
    {
        $client = $intake->client;

        if (! $client instanceof Client) {
            return 'Unknown';
        }

        return $this->personName($client->first_name, $client->middle_name, $client->last_name, $client->suffix);
    }

    private function beneficiaryName(Intake $intake): string
    {
        if ($intake->beneficiary_id === null) {
            return 'Same as client';
        }

        $beneficiary = $intake->beneficiary;

        if (! $beneficiary instanceof Beneficiary) {
            return 'Unknown';
        }

        return $this->personName(
            $beneficiary->first_name,
            $beneficiary->middle_name,
            $beneficiary->last_name,
            $beneficiary->suffix,
        );
    }

    private function place(Intake $intake): ?string
    {
        $barangay = $intake->barangay;

        if (! $barangay instanceof Barangay) {
            return null;
        }

        $municipality = $barangay->municipality;
        $parts = [];

        if ($municipality instanceof Municipality && $municipality->name !== '') {
            $parts[] = $municipality->name;
        }

        if ($barangay->name !== '') {
            $parts[] = $barangay->name;
        }

        return $parts === [] ? null : implode(', ', $parts);
    }

    private function personName(string $first, ?string $middle, string $last, ?string $suffix): string
    {
        $middleInitial = is_string($middle) && $middle !== ''
            ? ' '.mb_substr($middle, 0, 1).'.'
            : '';
        $suffixText = is_string($suffix) && $suffix !== '' ? ' '.$suffix : '';

        return trim($first.$middleInitial.' '.$last.$suffixText);
    }

    private function encodedAt(Intake $intake): string
    {
        return $intake->created_at?->timezone($this->timezone())->format('M j, g:i A') ?? '';
    }

    private function cell(?string $value): string
    {
        $value ??= '';

        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function timezone(): string
    {
        return (string) config('intakes.timezone', 'Asia/Manila');
    }
}
