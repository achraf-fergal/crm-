<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /**
     * Récupère une valeur de paramètre depuis la base de données.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::getValue($key, $default);
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (! function_exists('format_money')) {
    /**
     * Formate un montant avec la devise configurée dans les paramètres.
     */
    function format_money(float|int|string|null $amount, int $decimals = 0): string
    {
        $value = is_numeric($amount) ? (float) $amount : 0;
        $currency = setting('currency', 'MAD');

        return number_format($value, $decimals, ',', ' ').' '.$currency;
    }
}
