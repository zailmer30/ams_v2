<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Support\ApplicationSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function show(): Response
    {
        $this->authorize('viewAny', Setting::class);

        return Inertia::render('admin/settings', [
            'settings' => $this->rows(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $incoming */
        $incoming = $request->validated('settings');

        DB::transaction(function () use ($incoming): void {
            $settings = Setting::query()->whereIn('key', array_keys($incoming))->orderBy('id')->get();

            foreach ($settings as $setting) {
                $this->authorize('update', $setting);

                $next = $incoming[$setting->key] ?? '';
                $next = is_string($next) ? $next : '';

                if ($setting->value === $next) {
                    continue;
                }

                $before = $setting->value;
                $setting->value = $next;
                $setting->save();

                $this->audit->log('setting.updated', $setting, [
                    'key' => $setting->key,
                    'value' => $before,
                ], [
                    'key' => $setting->key,
                    'value' => $setting->value,
                ]);
            }
        });

        return redirect()->route('settings.show')->with('success', 'Settings saved.');
    }

    /**
     * @return list<array{key: string, label: string, value: string}>
     */
    private function rows(): array
    {
        $stored = Setting::query()->orderBy('key')->get()->keyBy('key');
        $rows = [];

        foreach (ApplicationSettings::LABELS as $key => $label) {
            $setting = $stored->get($key);

            if (! $setting instanceof Setting) {
                continue;
            }

            $rows[] = [
                'key' => $setting->key,
                'label' => $label,
                'value' => $setting->value,
            ];

            $stored->forget($key);
        }

        foreach ($stored as $setting) {
            $rows[] = [
                'key' => $setting->key,
                'label' => ApplicationSettings::label($setting->key),
                'value' => $setting->value,
            ];
        }

        return $rows;
    }
}
