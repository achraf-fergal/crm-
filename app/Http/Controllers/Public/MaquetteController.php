<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\MaquetteApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use RuntimeException;
use UnexpectedValueException;

class MaquetteController extends Controller
{
    public function show(
        string $apartmentId,
        MaquetteApiService $maquetteApi
    ): RedirectResponse {

        try {
            // 1. Retrieve apartment information using Maquette ID.
            $maquetteData = $maquetteApi->getApartment($apartmentId);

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

        if ($maquetteData === null) {
            abort(404, 'Appartement introuvable dans la Maquette.');
            }

        // 2. Find the existing CRM property using:
        //    - Exact apartment title
        //    - Exact project reference
$properties = Property::published()
    ->where('reference', $maquetteData['id_apartment'])
    ->whereHas('phase.project', function ($query) use ($maquetteData) {
        $query->where(
            'projects.reference',
            $maquetteData['project_reference']
        );
    })
    ->limit(2)
    ->get(['properties.id', 'properties.reference']);

if ($properties->isEmpty()) {
    abort(404, 'Appartement introuvable dans ce projet.');
}

if ($properties->count() > 1) {
    abort(409, 'Plusieurs appartements correspondent.');
}

$property = $properties->first();

$properties = Property::published()
    ->where('reference', $maquetteData['id_apartment'])
    ->whereHas('phase.project', function ($query) use ($maquetteData) {
        $query->where(
            'projects.reference',
            $maquetteData['project_reference']
        );
    })
    ->limit(2)
    ->get(['properties.id', 'properties.reference']);

if ($properties->isEmpty()) {
    abort(404, 'Appartement introuvable dans ce projet.');
}

if ($properties->count() > 1) {
    abort(409, 'Plusieurs appartements correspondent.');
}

$property = $properties->first();
$maquetteViewData = [];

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

foreach ($allowedFields as $field) {
    if (
        isset($maquetteData[$field])
        && is_scalar($maquetteData[$field])
    ) {
        $maquetteViewData[$field] = $maquetteData[$field];
    }
}
return redirect()
    ->route('public.properties.show', [
        'reference' => $property->reference
    ])
    ->with('maquetteData', $maquetteViewData);


    }
}
