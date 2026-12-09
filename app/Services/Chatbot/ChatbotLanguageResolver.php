<?php

namespace App\Services\Chatbot;

class ChatbotLanguageResolver
{
    public function resolve(string $message): ?string
    {
        $languageSample = preg_replace('/\b[A-Z]{2,}-?\d+\b/u', '', $message) ?? $message;
        preg_match_all('/\p{Arabic}+/u', $languageSample, $arabicGroups);
        preg_match_all('/\p{Latin}+/u', $languageSample, $latinGroups);

        if (count($arabicGroups[0] ?? []) > count($latinGroups[0] ?? [])) {
            return 'Arabic';
        }

        $message = mb_strtolower($languageSample, 'UTF-8');
        $darijaScore = $this->countMatches($message, [
            'bghit', 'bghina', 'bghiti', 'wach', 'fin', 'chno', 'chhal', 'kayn', 'kayna',
        ]);

        if ($darijaScore > 0) {
            return 'Moroccan Darija';
        }

        $frenchScore = $this->countMatches($message, [
            'bonjour', 'bonsoir', 'salut', 'merci', 'oui', 'je', 'suis', 'sommes', 'vous', 'votre',
            'une', 'des', 'les', 'dans', 'avec', 'pour', 'recherche', 'cherche', 'maison',
            'maisons', 'disponible', 'disponibles', 'donnez', 'donne', 'tous', 'toutes', 'ville',
            'logement', 'logements', 'appartement', 'appartements', 'où', 'quel', 'quels',
            'quelle', 'quelles', 'combien', 'vendre', 'vendu', 'proche', 'près', 'pourriez',
            'est', 'sont', 'nous', 'au', 'aux', 'du', 'et', 'mais', 'car', 'donc', 'à',
        ]);
        $englishScore = $this->countMatches($message, [
            'hello', 'hi', 'yes', 'thanks', 'please', 'i', 'you', 'we', 'they', 'the', 'this', 'that',
            'these', 'those', 'have', 'has', 'do', 'does', 'is', 'are', 'in', 'with', 'for',
            'looking', 'want', 'need', 'available', 'house', 'houses', 'home', 'homes',
            'apartment', 'apartments', 'where', 'which', 'what', 'show', 'give', 'all', 'city',
            'cities', 'property', 'properties', 'can', 'could', 'there', 'any', 'near', 'from',
            'find',
        ]);

        if ($frenchScore > $englishScore) {
            return 'French';
        }

        if ($englishScore > $frenchScore) {
            return 'English';
        }

        return null;
    }

    /** @param list<string> $vocabulary */
    private function countMatches(string $message, array $vocabulary): int
    {
        $tokens = preg_split('/[^\p{L}\p{M}]+/u', $message, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return count(array_intersect($tokens, $vocabulary));
    }
}
