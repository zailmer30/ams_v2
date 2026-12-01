<?php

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
     * @return array<string, array{0: array<string, mixed>}>
     */
    function amsPermissionRouteDataset(): array
    {
        $rows = [];

        foreach (amsPermissionMap()['routes'] as $route) {
            $key = $route['permission'].' '.$route['method'].' '.$route['uri'];
            $rows[$key] = [$route];
        }

        return $rows;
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
