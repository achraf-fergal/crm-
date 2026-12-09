<?php

namespace App\Services\Chatbot;

use App\Models\Project;
use Illuminate\Support\Str;

class PublicCityResolver
{
    /** @var array<string, list<string>> */
    private const VERIFIED_CITY_ALIASES = [
        'Casablanca' => ['casablanca', 'casa', 'الدار البيضاء'],
        'Marrakech' => [
            'marrakech', 'marrakesh', 'مراكش', 'مراكشة',
        ],
        'Tanger' => ['tanger', 'tangier', 'طنجة'],
    ];

    public function resolve(string $city): string
    {
        $candidate = $this->stripCityQualifier(trim($city));
        $normalized = $this->normalize($candidate);

        $canonicalCities = Project::query()
            ->published()
            ->whereNotNull('city')
            ->where('city', '<>', '')
            ->distinct()
            ->pluck('city');

        foreach ($canonicalCities as $canonicalCity) {
            if ($normalized === $this->normalize($canonicalCity)) {
                return trim($canonicalCity);
            }
        }

        foreach (self::VERIFIED_CITY_ALIASES as $canonicalCity => $aliases) {
            foreach ($aliases as $alias) {
                if ($normalized === $this->normalize($alias)) {
                    return $canonicalCity;
                }
            }
        }

        return $candidate;
    }

    private function stripCityQualifier(string $city): string
    {
        $prefixPatterns = [
            '/^(?:(?:في|ب|إلى|الى)\s+)?(?:ال)?مدينة\s+/u',
            '/^(?:(?:في|ب)\s+)?(?:ال)?مدينه\s+/u',
            '/^(?:(?:dans|à|de)\s+)?la\s+ville\s+de\s+/iu',
            '/^(?:(?:dans|à|de)\s+)?ville\s+de\s+/iu',
            '/^(?:(?:in|at|from)\s+)?(?:the\s+)?city\s+of\s+/iu',
            '/^(?:في|ب|إلى|الى)\s+/u',
            '/^(?:in|at|from|à|au|aux|en|dans)\s+/iu',
        ];

        foreach ($prefixPatterns as $pattern) {
            $city = preg_replace($pattern, '', $city, limit: 1) ?? $city;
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
