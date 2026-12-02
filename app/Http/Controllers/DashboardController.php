<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Dashboard\DashboardMetrics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardMetrics $metrics): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $filters = $metrics->filters($request);
        $series = $metrics->series($filters['range']);
        $week = $metrics->week();

        return Inertia::render('dashboard', [
            'greetingName' => $metrics->greetingName($user),
            'greeting' => $metrics->greeting(),
            'filters' => $filters,
            'period' => $metrics->period($filters['period']),
            'kpis' => $metrics->kpis($filters['period']),
            'approvedSeries' => $series['points'],
            'series' => [
                'range' => $filters['range'],
                'total' => $series['total'],
                'previous_total' => $series['previous_total'],
                'direction' => $series['direction'],
                'delta_ratio' => $series['delta_ratio'],
                'comparison_label' => $series['comparison_label'],
            ],
            'byType' => $metrics->byType($filters['period']),
            'byMunicipality' => $metrics->byMunicipality($filters['period']),
            'fundSources' => $metrics->fundSources($filters['year']),
            'years' => $metrics->years($filters['year']),
            'weekBySource' => $week['days'],
            'week' => [
                'referral_share' => $week['referral_share'],
                'previous_share' => $week['previous_share'],
                'direction' => $week['direction'],
                'share_delta' => $week['share_delta'],
            ],
            'recentIntakes' => $metrics->recentIntakes(),
            'awaitingReviewCount' => $metrics->awaitingReviewCount(),
            'canExport' => $user->can('intakes.export'),
        ]);
    }
}
