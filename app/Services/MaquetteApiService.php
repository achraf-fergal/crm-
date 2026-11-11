<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use UnexpectedValueException;
use App\Models\Setting;
class MaquetteApiService
{

public function getApartment(string $apartmentId): ?array
{
    if (!preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $apartmentId)) {
        throw new UnexpectedValueException('Invalid apartment ID.');
    }

$baseUrl = Setting::getValue('maquette_api_base_url');

// Fallback to .env if no database value exists.
if (blank($baseUrl)) {
    $baseUrl = config('services.maquette.base_url', '');
}

$baseUrl = rtrim((string) $baseUrl, '/');

if ($baseUrl === '') {
    throw new RuntimeException(
        'Maquette API URL is not configured.'
    );
}

    if ($baseUrl === '') {
        throw new RuntimeException(
            'MAQUETTE_API_BASE_URL is not configured.'
        );
    }

    $response = Http::acceptJson()
        ->connectTimeout(3)
        ->timeout(8)
        ->get(
            $baseUrl.'/apartments/'.rawurlencode($apartmentId)
        );

    if ($response->notFound()) {
        return null;
    }

    if (!$response->successful()) {
        throw new RuntimeException(
            'Maquette API returned HTTP '.$response->status()
        );
    }

    $payload = $response->json();

    if (
        !is_array($payload)
        || ($payload['success'] ?? false) !== true
        || !is_array($payload['data'] ?? null)
    ) {
        throw new UnexpectedValueException(
            'Invalid Maquette API response.'
        );
    }

    $data = $payload['data'];

    $returnedId = $data['id_apartment'] ?? null;
    $projectReference = $data['project_reference'] ?? null;

    if (
        !is_string($returnedId)
        || !hash_equals($apartmentId, $returnedId)
        || !is_string($projectReference)
        || trim($projectReference) === ''
    ) {
        throw new UnexpectedValueException(
            'Invalid apartment or project identifier.'
        );
    }

    return $data;
}

}
