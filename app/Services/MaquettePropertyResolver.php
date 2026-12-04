<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProjectApiConnection;
use App\Models\Property;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;
use UnexpectedValueException;

class MaquettePropertyResolver
{
    public function __construct(
        private MaquetteApiService $maquetteApi
    ) {
    }

    /**
     * Retrieve and validate the Maquette apartment,
     * then resolve its exact CRM property and project.
     *
     * @return array{maquette:array,maquetteViewData:array,property:Property,project:\App\Models\Project,connection:?ProjectApiConnection}
     */
    public function resolve(
        string $apartmentId,
        bool $requireAvailable = false,
        ?ProjectApiConnection $connection = null
    ): array {
        if (! preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $apartmentId)) {
            abort(404, 'Identifiant d’appartement invalide.');
        }

        // If no connection is passed (legacy URL), attempt unambiguous resolution
        if ($connection === null) {
            $connection = $this->resolveLegacyConnection($apartmentId);
        }

        if ($connection !== null) {
            if ($connection->isArchived()) {
                abort(404, 'La connexion API associée est archivée.');
            }
            if ($connection->isPaused()) {
                abort(409, 'La connexion API associée est temporairement suspendue.');
            }
            if (! $connection->isPublished()) {
                abort(404, 'La connexion API associée n’est pas active.');
            }
        }

        try {
            $maquetteData = $this->maquetteApi->getApartment($apartmentId, $connection);
        } catch (ConnectionException $exception) {
            report($exception);
            abort(503, 'Le service Maquette est indisponible.');
        } catch (UnexpectedValueException $exception) {
            report($exception);
            abort(502, 'Les données Maquette sont invalides.');
        } catch (RuntimeException $exception) {
            report($exception);
            abort(503, 'Impossible de récupérer les données Maquette : ' . $exception->getMessage());
        }

        if ($maquetteData === null) {
            abort(404, 'Appartement introuvable dans la Maquette.');
        }

        if (($maquetteData['id_apartment'] ?? null) !== $apartmentId) {
            abort(502, 'La référence appartement reçue est invalide.');
        }

        $projectReference = $maquetteData['project_reference'] ?? null;

        // If connection is specified, verify external project reference match
        if ($connection !== null && is_string($projectReference) && trim($projectReference) !== '') {
            $expectedProjectRef = $connection->external_project_reference ?: $connection->project?->reference;
            if ($expectedProjectRef && ! hash_equals(trim($expectedProjectRef), trim($projectReference))) {
                abort(409, 'Le projet de la maquette ne correspond pas au projet configuré.');
            }
        }

        $query = Property::query()
            ->with([
                'propertyType',
                'propertyStatus',
                'coverImage',
                'images',
                'phase.project.coverImage',
                'phase.project.images',
                'phase.project.agents',
            ])
            ->published();

        if ($connection !== null) {
            $query->whereHas('phase', function ($q) use ($connection) {
                $q->where('project_id', $connection->project_id);
            });
            // Try matching maquette_reference with this connection first or internal reference
            $query->where(function ($q) use ($connection, $apartmentId) {
                $q->where(function ($sub) use ($connection, $apartmentId) {
                    $sub->where('maquette_api_connection_id', $connection->id)
                        ->where('maquette_reference', $apartmentId);
                })->orWhere(function ($sub) use ($connection, $apartmentId) {
                    $sub->where(function ($c) use ($connection) {
                        $c->whereNull('maquette_api_connection_id')
                            ->orWhere('maquette_api_connection_id', $connection->id);
                    })->where('reference', $apartmentId);
                });
            });
        } elseif (is_string($projectReference) && trim($projectReference) !== '') {
            $query->whereHas('phase.project', function ($q) use ($projectReference) {
                $q->where('projects.reference', $projectReference);
            })->where(function ($q) use ($apartmentId) {
                $q->where('properties.maquette_reference', $apartmentId)
                    ->orWhere('properties.reference', $apartmentId);
            });
        } else {
            $query->where(function ($q) use ($apartmentId) {
                $q->where('properties.maquette_reference', $apartmentId)
                    ->orWhere('properties.reference', $apartmentId);
            });
        }

        $properties = $query->limit(2)->get();

        if ($properties->isEmpty()) {
            abort(404, 'Appartement introuvable dans ce projet.');
        }

        if ($properties->count() > 1) {
            abort(409, 'Plusieurs appartements correspondent.');
        }

        $property = $properties->first();
        $project = $property->phase?->project;

        if (! $project) {
            abort(404, 'Projet immobilier introuvable.');
        }

        if ($requireAvailable && $property->propertyStatus?->code !== 'available') {
            abort(409, 'Cet appartement n’est plus disponible.');
        }

        $allowedFields = [
            'id_apartment',
            'project_reference',
            'element_id',
            'floor',
            'rooms',
            'bedrooms',
            'bathrooms',
            'orientation',
            'view',
        ];

        $maquetteViewData = [];
        foreach ($allowedFields as $field) {
            if (isset($maquetteData[$field]) && is_scalar($maquetteData[$field])) {
                $maquetteViewData[$field] = $maquetteData[$field];
            }
        }

        return [
            'maquette' => $maquetteData,
            'maquetteViewData' => $maquetteViewData,
            'property' => $property,
            'project' => $project,
            'connection' => $connection,
        ];
    }

    /**
     * Resolve legacy route ambiguity.
     * Returns a unique ProjectApiConnection or null (for legacy global config fallback).
     * Aborts with 409 if multiple contradictory published connections exist for this apartment.
     */
    private function resolveLegacyConnection(string $apartmentId): ?ProjectApiConnection
    {
        // Check properties with this reference or maquette_reference
        $matchingProps = Property::query()
            ->where(function ($q) use ($apartmentId) {
                $q->where('maquette_reference', $apartmentId)
                    ->orWhere('reference', $apartmentId);
            })
            ->with('phase.project.apiConnections')
            ->get();

        $connectedIds = $matchingProps->pluck('maquette_api_connection_id')->filter()->unique();

        if ($connectedIds->count() === 1) {
            $conn = ProjectApiConnection::find($connectedIds->first());
            if ($conn && $conn->isPublished()) {
                return $conn;
            }
        } elseif ($connectedIds->count() > 1) {
            abort(409, 'Conflit : Cet appartement est associé à plusieurs connexions API actives.');
        }

        // If no explicit connection ID on the property, check the projects of the matching properties
        $projectIds = $matchingProps->map(fn($p) => $p->phase?->project_id)->filter()->unique();
        if ($projectIds->count() === 1) {
            $activeConns = ProjectApiConnection::active()
                ->where('project_id', $projectIds->first())
                ->get();
            if ($activeConns->count() === 1) {
                return $activeConns->first();
            }
            if ($activeConns->count() > 1) {
                abort(409, 'Conflit : Plusieurs connexions API actives existent pour ce projet. Veuillez utiliser le lien spécifique au projet.');
            }
        } elseif ($projectIds->count() > 1) {
            abort(409, 'Conflit : Plusieurs projets possèdent un appartement avec cette référence.');
        }

        // Check if there is globally only one active connection in the entire system
        $allActive = ProjectApiConnection::active()->get();
        if ($allActive->count() === 1) {
            return $allActive->first();
        }
        if ($allActive->count() > 1) {
            abort(409, 'Conflit : Plusieurs connexions API existent. Veuillez spécifier la connexion dans l\'URL.');
        }

        return null;
    }
}
