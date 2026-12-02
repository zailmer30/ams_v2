<?php

use App\Authorization\PermissionCatalog;
use App\Models\Barangay;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Load this from tests/Pest.php when merging into the starter kit:
 *
 *     require __DIR__.'/Support/helpers.php';
 */
if (! function_exists('amsPermissionMap')) {
    /**
     * @return array{
     *     permissions: list<string>,
     *     routes: list<array<string, mixed>>,
     *     legacy_report_paths: list<string>
     * }
     */
    function amsPermissionMap(): array
    {
        return require __DIR__.'/PermissionMap.php';
    }
}

if (! function_exists('amsPermissionRouteDataset')) {
    /**
     * Pest dataset: one row per mapped route, keyed for readable failure output.
     *
     * Pass true for routes Backend has registered, false for the rest.
     *
     * @return array<string, array{0: array<string, mixed>}>
     */
    function amsPermissionRouteDataset(?bool $live = null): array
    {
        $rows = [];

        foreach (amsPermissionMap()['routes'] as $route) {
            $isLive = (bool) ($route['live'] ?? false);

            if ($live !== null && $isLive !== $live) {
                continue;
            }

            $key = $route['permission'].' '.$route['method'].' '.$route['uri'];
            $rows[$key] = [$route];
        }

        return $rows;
    }
}

if (! function_exists('amsMaterializeRoute')) {
    /**
     * Replace {user} and {role} with real ids and supply bodies that pass validation.
     *
     * @param  array<string, mixed>  $route
     * @return array{0: string, 1: array<string, mixed>}
     */
    function amsMaterializeRoute(array $route): array
    {
        PermissionCatalog::sync();

        $params = [];
        $payload = is_array($route['payload'] ?? null) ? $route['payload'] : [];
        $needs = $route['needs'] ?? null;
        $suffix = Str::lower(Str::random(8));

        if ($needs === 'user' || str_contains((string) $route['uri'], '{user}')) {
            $subject = User::factory()->create();
            $params['user'] = $subject->id;

            if (($route['method'] ?? null) === 'PUT') {
                $payload = [
                    'name' => $subject->name,
                    'email' => $subject->email,
                ];
            }
        }

        if ($needs === 'role' || str_contains((string) $route['uri'], '{role}')) {
            $role = Role::query()->create([
                'name' => 'Matrix '.$suffix,
                'guard_name' => 'web',
                'key' => 'matrix-'.$suffix,
            ]);
            $params['role'] = $role->id;

            if (($route['method'] ?? null) === 'PUT') {
                $payload = [
                    'name' => $role->name,
                    'description' => 'Matrix role',
                    'permissions' => ['dashboard.view'],
                ];
            }
        }

        if ($needs === 'user-payload') {
            $payload = [
                'name' => 'Matrix User',
                'email' => "matrix-{$suffix}@example.com",
                'password' => 'password',
                'password_confirmation' => 'password',
            ];
        }

        if ($needs === 'role-payload') {
            $payload = [
                'name' => 'Matrix Role '.$suffix,
                'description' => 'Created by the permission matrix.',
                'permissions' => ['dashboard.view'],
            ];
        }

        if ($needs === 'fund-source-payload') {
            $payload = [
                'title' => 'Matrix Fund '.$suffix,
                'code' => 'MF'.$suffix,
            ];
        }

        if ($needs === 'assistance-payload') {
            $payload = [
                'name' => 'Matrix Assistance '.$suffix,
                'description' => 'hospital',
                'problem_presented' => 'The client needs help amounting to $bill.',
            ];
        }

        if ($needs === 'payee-payload') {
            $payload = [
                'name' => 'Matrix Payee '.$suffix,
                'payee_type' => 'hospital',
            ];
        }

        if ($needs === 'municipality-payload') {
            $payload = [
                'name' => 'Matrix Municipality '.$suffix,
                'psgc_code' => str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT),
            ];
        }

        if ($needs === 'intake' || $needs === 'draft-intake') {
            $intake = Intake::factory()->draft()->create();
            $params['intake'] = $intake->id;
        }

        if ($needs === 'for-review-intake') {
            $intake = Intake::factory()->forReview()->create();
            $params['intake'] = $intake->id;
        }

        if ($needs === 'returnable-intake') {
            $intake = Intake::factory()->forReview()->create();
            $params['intake'] = $intake->id;
        }

        if ($needs === 'approved-intake') {
            $intake = Intake::factory()->approved()->create();
            $params['intake'] = $intake->id;
        }

        if ($needs === 'intake-payload' || ($needs === 'draft-intake' && ($route['method'] ?? null) === 'PUT')) {
            $municipality = Municipality::factory()->create();
            $barangay = Barangay::factory()->create([
                'municipality_id' => $municipality->id,
            ]);
            $payload = amsIntakeDraftPayload($municipality->id, $barangay->id);
        }

        return [amsReplaceRouteParams((string) $route['uri'], $params), $payload];
    }
}

if (! function_exists('amsIntakeDraftPayload')) {
    /**
     * Minimum body that saves a Draft when the client is the beneficiary.
     *
     * @return array<string, mixed>
     */
    function amsIntakeDraftPayload(string $municipalityId, string $barangayId): array
    {
        return [
            'client_last_name' => 'Dela Cruz',
            'client_first_name' => 'Rosa',
            'client_gender' => 'female',
            'client_civil_status' => 'married',
            'client_municipality_id' => $municipalityId,
            'client_barangay_id' => $barangayId,
            'client_is_beneficiary' => true,
        ];
    }
}

if (! function_exists('amsLegacyReportPathDataset')) {
    /**
     * Pest dataset: the six old unauthenticated report paths.
     *
     * @return array<string, array{0: string}>
     */
    function amsLegacyReportPathDataset(): array
    {
        $rows = [];

        foreach (amsPermissionMap()['legacy_report_paths'] as $path) {
            $rows[$path] = [$path];
        }

        return $rows;
    }
}

if (! function_exists('amsReplaceRouteParams')) {
    /**
     * Replace {param} placeholders once models exist. Callers in todo tests
     * should swap this for real factory IDs.
     */
    function amsReplaceRouteParams(string $uri, array $params = []): string
    {
        foreach ($params as $key => $value) {
            $uri = str_replace('{'.$key.'}', (string) $value, $uri);
        }

        return $uri;
    }
}
