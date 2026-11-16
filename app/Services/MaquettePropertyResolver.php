<?php

namespace App\Services;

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
     */
    public function resolve(string $apartmentId): array
    {
        try {
            $maquetteData = $this->maquetteApi->getApartment($apartmentId);

        } catch (ConnectionException $exception) {

            report($exception);

            abort(503, 'Le service Maquette est indisponible.');

        } catch (UnexpectedValueException $exception) {

            report($exception);

            abort(502, 'Les données Maquette sont invalides.');

        } catch (RuntimeException $exception) {

            report($exception);

            abort(503, 'Impossible de récupérer les données Maquette.');
        }

        /*
        |--------------------------------------------------------------------------
        | Apartment validation
        |--------------------------------------------------------------------------
        */

        if ($maquetteData === null) {
            abort(404, 'Appartement introuvable dans la Maquette.');
        }

        if (($maquetteData['id_apartment'] ?? null) !== $apartmentId) {
            abort(502, 'La référence appartement reçue est invalide.');
        }

        $projectReference = $maquetteData['project_reference'] ?? null;

        if (! is_string($projectReference) || trim($projectReference) === '') {
            abort(502, 'La référence du projet est absente ou invalide.');
        }

        /*
        |--------------------------------------------------------------------------
        | Exact CRM matching
        |--------------------------------------------------------------------------
        |
        | id_apartment     -> properties.reference
        | project_reference -> projects.reference
        |
        */

        $properties = Property::query()
            ->with([
                'propertyType',
                'propertyStatus',
                'coverImage',
                'images',
                'phase.project.coverImage',
                'phase.project.images',
                'phase.project.agents',
            ])
            ->published()
            ->where('properties.reference', $apartmentId)
            ->whereHas('phase.project', function ($query) use ($projectReference) {
                $query->where(
                    'projects.reference',
                    $projectReference
                );
            })
            ->limit(2)
            ->get();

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

        /*
        |--------------------------------------------------------------------------
        | Availability validation
        |--------------------------------------------------------------------------
        |
        | A published property is not necessarily available.
        | Reserved or sold properties must not accept new
        | acquisition requests.
        |
        */

        if ($property->propertyStatus?->code !== 'available') {
            abort(409, 'Cet appartement n’est plus disponible.');
        }

        /*
        |--------------------------------------------------------------------------
        | Whitelisted Maquette display data
        |--------------------------------------------------------------------------
        */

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
            if (
                isset($maquetteData[$field])
                && is_scalar($maquetteData[$field])
            ) {
                $maquetteViewData[$field] = $maquetteData[$field];
            }
        }

        return [
            'maquette' => $maquetteData,
            'maquetteViewData' => $maquetteViewData,
            'property' => $property,
            'project' => $project,
        ];
    }
}
