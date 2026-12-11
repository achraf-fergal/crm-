<?php

namespace App\Support;

use Illuminate\Support\Str;

class AttributeColumnKey
{
    public static function fromHeading(string $heading): string
    {
        $normalized = AttributeHeadingNormalizer::normalize($heading);
        $slug = Str::slug($normalized, '_');
        $slug = $slug !== '' ? $slug : 'attribute';

        return mb_substr($slug, 0, 100).'_'.substr(hash('sha256', $normalized), 0, 12);
    }
}
