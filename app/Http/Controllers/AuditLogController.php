<?php

namespace App\Http\Controllers;

use App\Exceptions\MissingPermissionException;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->user()?->can('audit.view')) {
            throw new MissingPermissionException('audit.view');
        }

        $logs = AuditLog::query()
            ->with('actor:id,name,email')
            ->latest()
            ->paginate(25)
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
        ]);
    }
}
