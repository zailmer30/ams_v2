<?php

namespace App\Support;

/**
 * Printout images inlined as data URIs, so DOMPDF never reads files or URLs
 * and the same HTML renders under any PDF driver.
 */
final class ReportImages
{
    /** @var array<string, string> */
    private static array $cache = [];

    public static function uri(string $name): string
    {
        if (isset(self::$cache[$name])) {
            return self::$cache[$name];
        }

        $path = resource_path('images/reports/'.basename($name));
        $contents = is_file($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            return self::$cache[$name] = '';
        }

        $mime = str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg';

        return self::$cache[$name] = 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
