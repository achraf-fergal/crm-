<?php

namespace App\Support;

use Illuminate\Support\Str;

class AttributeHeadingNormalizer
{
    public static function normalize(string $heading): string
    {
        $text = mb_strtolower(trim($heading));
        $parts = preg_split('/([^\p{Latin}\p{M}\p{N}]+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [$text];
        foreach ($parts as &$part) {
            if (preg_match('/\p{Latin}/u', $part) === 1) {
                $part = Str::ascii($part);
            }
        }
        unset($part);
        $text = implode('', $parts);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
