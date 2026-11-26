<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

class MaquetteUrlValidator
{
    /**
     * Validate a URL against SSRF and protocol policies.
     *
     * @throws InvalidArgumentException
     */
    public static function validate(string $url): string
    {
        $url = trim($url);
        if (blank($url)) {
            throw new InvalidArgumentException('L\'URL ne peut pas être vide.');
        }

        $parsed = parse_url($url);
        if (! $parsed || ! isset($parsed['scheme']) || ! isset($parsed['host'])) {
            throw new InvalidArgumentException('URL invalide.');
        }

        $scheme = strtolower($parsed['scheme']);
        $host = strtolower($parsed['host']);

        if (! empty($parsed['user']) || ! empty($parsed['pass'])) {
            throw new InvalidArgumentException('Les identifiants utilisateur dans l\'URL ne sont pas autorisés.');
        }

        $isLocalOrTesting = app()->environment('local', 'testing');

        if (! $isLocalOrTesting && $scheme !== 'https') {
            throw new InvalidArgumentException('Seul le protocole HTTPS est autorisé en production.');
        }

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Protocole non supporté.');
        }

        if (! $isLocalOrTesting) {
            if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true) || str_ends_with($host, '.localhost')) {
                throw new InvalidArgumentException('Les adresses locales ne sont pas autorisées en production.');
            }

            $dnsRecords = @dns_get_record($host, DNS_A | DNS_AAAA);
            $ips = collect($dnsRecords ?: [])
                ->map(fn ($record) => $record['ip'] ?? $record['ipv6'] ?? null)
                ->filter()
                ->values();

            if (filter_var($host, FILTER_VALIDATE_IP)) {
                $ips = collect([$host]);
            }

            if ($ips->isEmpty()) {
                throw new InvalidArgumentException('Impossible de résoudre l’adresse de l’hôte.');
            }

            foreach ($ips as $ip) {
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    throw new InvalidArgumentException('L’URL cible pointe vers une adresse IP privée ou réservée.');
                }
            }
        }

        return rtrim($url, '/');
    }
}
