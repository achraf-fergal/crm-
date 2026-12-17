<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Phase;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Support\BooleanValueParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MaquetteApartmentImportService
{
    /**
     * Fetch all apartments from the Maquette API connection and create/update them in CRM.
     *
     * @return array{
     *     total: int,
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     errors: array<string>
     * }
     */
    public function import(ProjectApiConnection $connection, ?int $phaseId = null): array
    {
        $project = $connection->project;
        if (! $project) {
            throw new RuntimeException('Le projet de la connexion Maquette est introuvable.');
        }

        $phase = null;
        if ($phaseId !== null) {
            $phase = Phase::where('project_id', $project->id)->find($phaseId);
            if (! $phase) {
                throw new RuntimeException("La tranche indiquee est invalide ou n'appartient pas au projet de cette connexion.");
            }
        }

        $baseUrl = rtrim((string) $connection->base_url, '/');
        if (blank($baseUrl)) {
            throw new RuntimeException('L\'URL de base de la connexion n\'est pas configurée.');
        }

        $validatedUrl = MaquetteUrlValidator::validate($baseUrl);

        // Build request URL for apartments list
        $credentials = $connection->credentials ?? [];
        $token = is_array($credentials) ? (string) ($credentials['token'] ?? '') : '';

        $client = Http::acceptJson()->timeout(15)->withOptions(['allow_redirects' => false]);
        if (! blank($token)) {
            $client = $client->withToken($token);
        }

        // Try /admin/api.php first, then /api/apartments
        $endpoint = str_ends_with($validatedUrl, '/api')
            ? $validatedUrl.'/apartments'
            : $validatedUrl.'/admin/api.php';

        $response = $client->get($endpoint);

        if (! $response->successful()) {
            throw new RuntimeException("Échec de communication avec la Maquette (Code HTTP {$response->status()}).");
        }

        $items = $response->json();
        if (isset($items['data']) && is_array($items['data'])) {
            $items = $items['data'];
        }

        if (! is_array($items)) {
            throw new RuntimeException('Format de réponse Maquette invalide (tableau attendu).');
        }

        // Use the explicit phase when provided; only an omitted phase may fall back.
        if ($phaseId === null) {
            $phase = $project->phases()->first();
        }
        if (! $phase) {
            // Create a default phase if none exists
            $phase = $project->phases()->create([
                'reference' => 'PHS-'.Str::upper(Str::random(12)),
                'name' => 'Phase 1',
                'description' => 'Phase principale générée automatiquement',
            ]);
        }

        // New records use CRM configuration; existing CRM status is never Maquette-owned.
        $defaultStatus = PropertyStatus::active()->default()->first()
            ?? PropertyStatus::active()->where('code', 'available')->first();
        if (! $defaultStatus) {
            throw new RuntimeException('Aucun statut actif par défaut n’est configuré dans le CRM.');
        }

        $typeAppartement = PropertyType::where('name', 'Appartement')->first();
        $typeMagasin = PropertyType::where('name', 'Magasin')->first()
            ?? PropertyType::where('name', 'Local commercial')->first();

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                $skipped++;

                continue;
            }

            $ref = trim((string) ($item['ID_AFFICHE'] ?? $item['ID'] ?? $item['reference'] ?? ''));
            if (blank($ref)) {
                $skipped++;

                continue;
            }

            try {
                DB::transaction(function () use (
                    $item,
                    $ref,
                    $phase,
                    $connection,
                    $defaultStatus,
                    $typeAppartement,
                    $typeMagasin,
                    &$created,
                    &$updated
                ) {
                    $surface = (float) ($item['SURFACE_APP'] ?? $item['surface'] ?? 0);
                    $surfaceTer = isset($item['SURFACE_TER']) && is_numeric($item['SURFACE_TER']) ? (float) $item['SURFACE_TER'] : null;
                    $surfaceCad = isset($item['SURFACE_CAD']) && is_numeric($item['SURFACE_CAD']) ? (float) $item['SURFACE_CAD'] : null;
                    $building = trim((string) ($item['IMMEBLE'] ?? ''));
                    $appNum = trim((string) ($item['BIEN'] ?? $item['APP'] ?? ''));
                    $rawFloor = $item['ETAGE'] ?? $item['floor'] ?? null;
                    $floor = $rawFloor !== null && trim((string) $rawFloor) !== '' && is_numeric($rawFloor)
                        ? (int) $rawFloor
                        : null;
                    $rawType = strtoupper(trim((string) ($item['TYPE'] ?? $item['type'] ?? '')));
                    $t360 = trim((string) ($item['T360'] ?? ''));
                    $idGesimo = trim((string) ($item['ID_GESIMO'] ?? ''));
                    $has2d = $this->nullableBooleanField($item, ['C2D', '2D']);
                    $has3d = $this->nullableBooleanField($item, ['C3D', '3D']);

                    // Determine property type
                    $propType = ($rawType === 'MAG' || str_contains($rawType, 'COMMERCIAL'))
                        ? $typeMagasin
                        : $typeAppartement;
                    if (! $propType) {
                        throw new RuntimeException('Aucun type de bien correspondant n’est configuré dans le CRM.');
                    }

                    // Label / Title
                    $titlePrefix = ($rawType === 'MAG') ? 'Magasin' : 'Appartement';
                    $typeDetails = ! blank($rawType) && $rawType !== 'MAG' ? " ({$rawType}" : '';
                    $floorDetails = $floor === null ? '' : ($floor === 0 ? ' - RDC)' : ($typeDetails ? " - Étage {$floor})" : " (Étage {$floor})"));
                    $title = "{$titlePrefix} {$ref}".($typeDetails && $floor !== null ? $floorDetails : ($floor === null ? '' : ($floor === 0 ? ' (RDC)' : " (Étage {$floor})")));

                    // A Maquette reference is only authoritative within its own API connection.
                    $existing = Property::where('maquette_api_connection_id', $connection->id)
                        ->where('maquette_reference', $ref)
                        ->first();

                    if ($existing) {
                        $updateData = [
                            'maquette_api_connection_id' => $connection->id,
                            'maquette_reference' => $ref,
                            'building' => $building ?: $existing->building,
                            'apartment_number' => $appNum ?: $existing->apartment_number,
                            'architectural_type' => $rawType ?: $existing->architectural_type,
                            'surface' => $surface > 0 ? $surface : $existing->surface,
                            'surface_habitable' => $surface > 0 ? $surface : $existing->surface_habitable,
                            'surface_terrasse' => $surfaceTer ?? $existing->surface_terrasse,
                            'surface_cadastrale' => $surfaceCad ?? $existing->surface_cadastrale,
                            't360' => $t360 ?: $existing->t360,
                            'id_gesimo' => $idGesimo ?: $existing->id_gesimo,
                        ];

                        if (array_key_exists('ETAGE', $item) || array_key_exists('floor', $item)) {
                            $floorValue = $item['ETAGE'] ?? $item['floor'];
                            if (is_numeric($floorValue)) {
                                $updateData['floor'] = (int) $floorValue;
                            }
                        }

                        if ($has2d !== null) {
                            $updateData['has_2d'] = $has2d;
                        }

                        if ($has3d !== null) {
                            $updateData['has_3d'] = $has3d;
                        }

                        $existing->update($updateData);
                        $updated++;
                    } else {
                        $referenceConflicts = app(PropertyReferenceUniqueness::class)
                            ->matchesInProject((int) $connection->project_id, $ref);
                        if ($referenceConflicts->isNotEmpty()) {
                            throw new RuntimeException('La reference CRM est deja utilisee dans une autre propriete du projet.');
                        }

                        Property::create([
                            'phase_id' => $phase->id,
                            'property_type_id' => $propType->id,
                            'property_status_id' => $defaultStatus?->id,
                            'reference' => $ref,
                            'maquette_reference' => $ref,
                            'maquette_api_connection_id' => $connection->id,
                            'title' => $title,
                            'building' => $building ?: null,
                            'apartment_number' => $appNum ?: null,
                            'floor' => $floor,
                            'architectural_type' => $rawType ?: null,
                            'surface' => $surface > 0 ? $surface : 50.0,
                            'surface_habitable' => $surface > 0 ? $surface : null,
                            'surface_terrasse' => $surfaceTer,
                            'surface_cadastrale' => $surfaceCad,
                            't360' => $t360 ?: null,
                            'id_gesimo' => $idGesimo ?: null,
                            'has_2d' => $has2d,
                            'has_3d' => $has3d,
                            'price' => 0.0, // Commercial sets the price later or imports from pricing table
                            'is_published' => false,
                        ]);
                        $created++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = "Erreur sur le bien {$ref} : ".$e->getMessage();
            }
        }

        // Update connection health and last sync timestamp
        $connection->update([
            'health_status' => 'healthy',
            'last_tested_at' => now(),
            'last_success_at' => now(),
            'last_error_code' => null,
            'last_error_message' => null,
        ]);

        return [
            'total' => count($items),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /** @param array<string, mixed> $item
     * @param  list<string>  $keys
     */
    private function nullableBooleanField(array $item, array $keys): ?bool
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $item)) {
                continue;
            }

            $value = $item[$key];
            if ($value === null || (is_string($value) && trim($value) === '')) {
                return null;
            }

            $parsed = BooleanValueParser::parse($value);
            if ($parsed !== null) {
                return $parsed;
            }

            return in_array(mb_strtolower(trim((string) $value)), ['x', 'y', 'o'], true)
                ? true
                : (mb_strtolower(trim((string) $value)) === 'n' ? false : null);
        }

        return null;
    }
}
