<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexAuditLogsRequest;
use App\Models\AuditLog;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(IndexAuditLogsRequest $request): Response
    {
        $filters = $request->filters();

        $logs = $request
            ->constrain(AuditLog::query()->with('actor:id,name,email'))
            ->latest()
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'actor' => $log->actor === null ? null : [
                    'id' => $log->actor->id,
                    'name' => $log->actor->name,
                    'email' => $log->actor->email,
                ],
                'subject_type' => class_basename($log->subject_type),
                'subject_id' => $log->subject_id,
                'before' => $log->before,
                'after' => $log->after,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('audit/index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => $this->actionOptions(),
            'actors' => $this->actorOptions(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function actionOptions(): array
    {
        $actions = [];

        foreach (AuditLog::query()->distinct()->orderBy('action')->pluck('action') as $action) {
            if (is_string($action) && $action !== '') {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function actorOptions(): array
    {
        $actors = [];

        foreach (
            User::query()
                ->whereIn('id', AuditLog::query()->select('actor_id')->whereNotNull('actor_id'))
                ->orderBy('name')
                ->get(['id', 'name']) as $user
        ) {
            $actors[] = [
                'id' => $user->id,
                'name' => $user->name,
            ];
        }

        return $actors;
    }
}
