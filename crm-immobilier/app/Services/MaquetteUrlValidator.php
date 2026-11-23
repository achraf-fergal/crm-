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

        if (isset($parsed['query']) || isset($parsed['fragment'])) {
            throw new InvalidArgumentException('Les paramètres et fragments URL ne sont pas autorisés.');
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

            $allowedHosts = array_map('strtolower', config('services.maquette.allowed_hosts', []));
            if (! in_array($host, $allowedHosts, true)) {
                throw new InvalidArgumentException('Le domaine Maquette ne figure pas dans la liste des hôtes autorisés.');
            }

            if (filter_var($host, FILTER_VALIDATE_IP)) {
                $ips = [$host];
            } else {
                $records = @dns_get_record($host, DNS_A | DNS_AAAA);
                $ips = [];
                foreach ($records ?: [] as $record) {
                    if (! empty($record['ip'])) $ips[] = $record['ip'];
                    if (! empty($record['ipv6'])) $ips[] = $record['ipv6'];
                }
                $ips = array_values(array_unique($ips));
            }

            if ($ips === []) {
                throw new InvalidArgumentException('Impossible de résoudre l\'adresse de l\'hôte.');
            }

            foreach ($ips as $ip) {
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    throw new InvalidArgumentException('L\'URL cible pointe vers une adresse IP privée ou réservée.');
                }
            }
        }

        return rtrim($url, '/');
    }
}
