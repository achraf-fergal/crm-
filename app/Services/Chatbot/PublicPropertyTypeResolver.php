<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Str;

class PublicPropertyTypeResolver
{
    /** @var array<string, list<string>> */
    private const VERIFIED_TYPE_ALIASES = [
        'Appartement' => [
            'appartement', 'appartements', 'apartment', 'apartments', 'appartment', 'appartemnt',
            'flat', 'flats', 'شقة', 'الشقة', 'شقق', 'الشقق',
        ],
        'Maison' => [
            'maison', 'maisons', 'house', 'houses', 'home', 'homes',
            'منزل', 'المنزل', 'منازل', 'المنازل', 'بيت', 'البيت', 'بيوت', 'البيوت',
        ],
    ];

    public function resolve(string $type): string
    {
        $normalized = $this->normalize($type);

        foreach (self::VERIFIED_TYPE_ALIASES as $canonicalType => $aliases) {
            foreach ($aliases as $alias) {
                if ($normalized === $this->normalize($alias)) {
                    return $canonicalType;
                }
            }
        }

        return trim($type);
    }

    private function normalize(string $type): string
    {
        $type = mb_strtolower(trim($type), 'UTF-8');
        $type = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $type) ?? $type;

        if (preg_match('/\p{Arabic}/u', $type) !== 1) {
            $type = Str::ascii($type);
        }

        return preg_replace('/[\s\p{P}\p{S}]+/u', '', $type) ?? $type;
    }
}
