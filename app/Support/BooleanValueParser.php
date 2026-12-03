<?php

namespace App\Support;

use Illuminate\Support\Str;

final class BooleanValueParser
{
    public static function parse(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return match ($value) {
                1 => true,
                0 => false,
                default => null,
            };
        }

        if (! is_string($value)) {
            return null;
        }

        return match (Str::lower(trim($value))) {
            '1', 'true', 'yes', 'oui' => true,
            '0', 'false', 'no', 'non' => false,
            default => null,
        };
    }
}
