<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Str;

class PublicCityResolver
{
    /** @var array<string, list<string>> */
    private const VERIFIED_CITY_ALIASES = [
        'Casablanca' => ['casablanca', 'casa', 'الدار البيضاء'],
        'Marrakech' => ['marrakech', 'marrakesh', 'مراكش'],
        'Tanger' => ['tanger', 'tangier', 'طنجة'],
    ];

    public function resolve(string $city): string
    {
        $normalized = $this->normalize($city);

        foreach (self::VERIFIED_CITY_ALIASES as $canonicalCity => $aliases) {
            foreach ($aliases as $alias) {
                if ($normalized === $this->normalize($alias)) {
                    return $canonicalCity;
                }
            }
        }

        return trim($city);
    }

    private function normalize(string $city): string
    {
        $city = mb_strtolower(trim($city));
        $city = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $city);
        $city = str_replace('ى', 'ي', $city);
        $city = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $city) ?? $city;

        if (preg_match('/\p{Arabic}/u', $city) !== 1) {
            $city = Str::ascii($city);
        }

        return preg_replace('/[\s\p{P}\p{S}]+/u', '', $city) ?? $city;
    }
}
