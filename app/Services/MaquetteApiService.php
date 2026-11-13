<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Property;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use UnexpectedValueException;

class MaquetteApiService
{
    /**
     * Synchronise le statut d'un bien du CRM vers la Maquette Interactive.
     *
     * @param  \App\Models\Property  $property
     * @param  string|null  $statusCode  Code du statut CRM (ex: 'available', 'reserved', 'sold')
     * @return array{success: bool, message: string, data?: array}
     */
    public function syncPropertyStatus(Property $property, ?string $statusCode = null): array
    {
        $baseUrl = Setting::getValue('maquette_api_base_url');

        // Fallback to config if no database setting is defined
        if (blank($baseUrl)) {
            $baseUrl = config('services.maquette.base_url', '');
        }

        $baseUrl = rtrim((string) $baseUrl, '/');

        if ($baseUrl === '') {
            return [
                'success' => false,
                'message' => 'L’URL de l’API Maquette n’est pas configurée.',
            ];
        }

        $token = Setting::getValue('maquette_api_secret_token')
            ?: config('services.maquette.secret_token', 'MouzouneSecretSyncKey2026');

        $statusCode = $statusCode ?? $property->propertyStatus?->code ?? 'available';

        // Mapping des statuts CRM vers Maquette (D, R, V)
        $statusMap = [
            'available'      => 'D',
            'reserved'       => 'R',
            'negotiation'    => 'R',
            'under_contract' => 'R',
            'pending'        => 'R',
            'to_renovate'    => 'R',
            'sold'           => 'V',
            'rented'         => 'V',
        ];

        $maquetteEtat = $statusMap[$statusCode] ?? 'D';

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->connectTimeout(2)
                ->timeout(5)
                ->post($baseUrl . '/admin/api_status.php', [
                    'reference' => $property->reference,
                    'etat'      => $maquetteEtat,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Statut synchronisé avec la maquette.',
                    'data'    => $response->json(),
                ];
            }

            return [
                'success' => false,
                'message' => 'Erreur HTTP ' . $response->status() . ' reçue de la Maquette.',
                'data'    => $response->json(),
            ];

        } catch (\Throwable $e) {
            report($e);

            return [
                'success' => false,
                'message' => 'Impossible de contacter le serveur de la Maquette : ' . $e->getMessage(),
            ];
        }
    }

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
