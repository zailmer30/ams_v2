<?php

namespace App\Support;

final class PageSize
{
    /** @var list<int> */
    public const ALLOWED = [10, 15, 25, 50, 100];

    public static function resolve(mixed $value, int $default): int
    {
        if (! is_int($value) && ! (is_string($value) && is_numeric($value))) {
            return $default;
        }

        $size = (int) $value;

        return in_array($size, self::ALLOWED, true) ? $size : $default;
    }
}
