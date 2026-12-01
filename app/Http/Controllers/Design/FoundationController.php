<?php

namespace App\Http\Controllers\Design;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FoundationController extends Controller
{
    /**
     * @return list<string>
     */
    private const STATUSES = ['Draft', 'For review', 'Approved', 'Released', 'Returned'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $date = (string) $request->query('date', '');
        $sort = (string) $request->query('sort', 'encoded_at');
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $state = (string) $request->query('state', '');
        $perPage = (int) $request->query('per_page', 12);
        $page = max(1, (int) $request->query('page', 1));

        if (! in_array($perPage, [12, 25, 50], true)) {
            $perPage = 12;
        }

        if (! in_array($sort, ['control_no', 'client', 'amount', 'status', 'encoded_at'], true)) {
            $sort = 'encoded_at';
        }

        if (! in_array($status, ['all', ...self::STATUSES], true)) {
            $status = 'all';
        }

        $filtered = array_values(array_filter(
            $this->rows($request),
            fn (array $row): bool => $this->matches($row, $search, $date),
        ));

        $counts = ['All' => count($filtered)];

        foreach (self::STATUSES as $name) {
            $counts[$name] = count(array_filter(
                $filtered,
                fn (array $row): bool => $row['status'] === $name,
            ));
        }

        if ($status !== 'all') {
            $filtered = array_values(array_filter(
                $filtered,
                fn (array $row): bool => $row['status'] === $status,
            ));
        }

        usort($filtered, function (array $left, array $right) use ($sort, $direction): int {
            $result = match ($sort) {
                'amount' => $left['amount'] <=> $right['amount'],
                'client' => $left['client'] <=> $right['client'],
                'status' => $left['status'] <=> $right['status'],
                'control_no' => $left['control_no'] <=> $right['control_no'],
                default => $left['encoded_at'] <=> $right['encoded_at'],
            };

            return $direction === 'asc' ? $result : -$result;
        });

        $total = $state === 'empty' ? 0 : count($filtered);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $slice = $state === 'empty'
            ? []
            : array_slice($filtered, ($page - 1) * $perPage, $perPage);

        return Inertia::render('design/foundation', [
            'rows' => $slice,
            'meta' => [
                'from' => $total === 0 ? null : (($page - 1) * $perPage) + 1,
                'to' => $total === 0 ? null : (($page - 1) * $perPage) + count($slice),
                'total' => $total,
                'currentPage' => $page,
                'lastPage' => $lastPage,
                'perPage' => $perPage,
            ],
            'sort' => [
                'column' => $sort,
                'direction' => $direction,
            ],
            'filters' => [
                'status' => $status,
                'search' => $search,
                'date' => $date,
                'perPage' => $perPage,
            ],
            'tabCounts' => $counts,
            'error' => $state === 'error' ? [
                'title' => "Couldn't load intakes",
                'description' => 'The server took too long to respond. Your filters are kept, so nothing is lost.',
                'reference' => 'AMS-504-7F2K',
            ] : null,
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        /** @var list<int|string> $rawIds */
        $rawIds = $validated['ids'];
        $ids = array_map(static fn (int|string $id): int => (int) $id, $rawIds);
        $byId = [];

        foreach ($this->rows($request) as $row) {
            $byId[$row['id']] = $row;
        }

        foreach ($ids as $id) {
            if (! isset($byId[$id]) || $byId[$id]['status'] !== 'Draft') {
                return back()->withErrors([
                    'ids' => 'Only drafts can be deleted.',
                ]);
            }
        }

        $deleted = array_values(array_unique([...$this->deletedIds($request), ...$ids]));
        $request->session()->put('design.foundation.deleted', $deleted);

        return back()->with('success', 'Drafts deleted.');
    }

    /**
     * @param  array{id: int, control_no: string, client: string, initials: string, assistance: string, type: string, amount: int, status: string, encoded_at: string}  $row
     */
    private function matches(array $row, string $search, string $date): bool
    {
        if ($date === '2026-11' && ! str_starts_with($row['encoded_at'], '2026-11')) {
            return false;
        }

        if ($search === '') {
            return true;
        }

        $haystack = strtolower($row['client'].' '.$row['control_no'].' '.$row['assistance']);

        return str_contains($haystack, strtolower($search));
    }

    /**
     * @return list<int>
     */
    private function deletedIds(Request $request): array
    {
        $stored = $request->session()->get('design.foundation.deleted', []);

        if (! is_array($stored)) {
            return [];
        }

        $ids = [];

        foreach ($stored as $id) {
            if (is_int($id)) {
                $ids[] = $id;
            } elseif (is_string($id) && ctype_digit($id)) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /**
     * @return list<array{id: int, control_no: string, client: string, initials: string, assistance: string, type: string, amount: int, status: string, encoded_at: string}>
     */
    private function rows(Request $request): array
    {
        $deleted = array_flip($this->deletedIds($request));
        $assistances = ['Medical', 'Hospital Bill', 'Burial', 'Educational', 'Transportation', 'Food'];
        $types = ['Guarantee Letter', 'Cash Advance', 'Cheque'];
        $rows = [];

        for ($id = 1; $id <= 1284; $id++) {
            if (isset($deleted[$id])) {
                continue;
            }

            $rows[] = [
                'id' => $id,
                'control_no' => sprintf('2026-11-%04d', $id),
                'client' => 'Client '.$id,
                'initials' => 'C'.substr((string) $id, -1),
                'assistance' => $assistances[$id % count($assistances)],
                'type' => $types[$id % count($types)],
                'amount' => $id * 1000,
                'status' => $this->statusFor($id),
                'encoded_at' => CarbonImmutable::parse('2026-11-30 18:00:00')->subHours($id)->toIso8601String(),
            ];
        }

        return $rows;
    }

    private function statusFor(int $id): string
    {
        if ($id <= 18) {
            return 'Draft';
        }

        if ($id <= 55) {
            return 'For review';
        }

        if ($id <= 107) {
            return 'Approved';
        }

        if ($id <= 1278) {
            return 'Released';
        }

        return 'Returned';
    }
}
