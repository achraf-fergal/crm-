<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use UnexpectedValueException;

class MaquetteApiService
{
    /**
     * Retrieve one apartment from the configured Maquette API.
     *
     * Returns null when the provider responds with 404.
     * Throws ConnectionException when the provider cannot be reached,
     * RuntimeException for HTTP/configuration errors and
     * UnexpectedValueException for an invalid API payload.
     *
     * @return array<string, mixed>|null
     */
    public function getApartment(string $apartmentId): ?array
    {
        if (! preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $apartmentId)) {
            throw new UnexpectedValueException('Invalid apartment identifier.');
        }

        $baseUrl = rtrim((string) config('services.maquette.base_url'), '/');

        if ($baseUrl === '') {
            throw new RuntimeException('MAQUETTE_API_BASE_URL is not configured.');
        }

        $response = Http::acceptJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->get($baseUrl.'/apartments/'.rawurlencode($apartmentId));

        if ($response->notFound()) {
            return null;
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                'Maquette API returned HTTP '.$response->status().'.'
            );
        }

        $payload = $response->json();

        if (
            ! is_array($payload)
            || ($payload['success'] ?? false) !== true
            || ! is_array($payload['data'] ?? null)
        ) {
            throw new UnexpectedValueException('Maquette API returned an invalid response structure.');
        }

        $apartment = $payload['data'];
        $returnedId = $apartment['id_apartment'] ?? null;

        if (
            (! is_string($returnedId) && ! is_int($returnedId))
            || ! hash_equals($apartmentId, (string) $returnedId)
        ) {
            throw new UnexpectedValueException(
                'Maquette API response is missing the requested id_apartment.'
            );
        }

        // Prefer the CRM reference supplied by the provider. If the provider
        // does not expose one, use id_apartment only when both systems share it.
        $reference = $apartment['reference'] ?? $returnedId;

        if ((! is_string($reference) && ! is_int($reference)) || trim((string) $reference) === '') {
            throw new UnexpectedValueException('Maquette API response contains an invalid property reference.');
        }

        $apartment['reference'] = trim((string) $reference);

        return $apartment;
    }
}
