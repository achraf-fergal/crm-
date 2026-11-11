<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\MaquetteApiService;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;
use UnexpectedValueException;

class MaquetteController extends Controller
{
    /**
     * Resolve a Maquette apartment ID to an existing, published CRM property
     * and render the existing Bien detail page.
     */
    public function show(string $apartmentId, MaquetteApiService $maquetteApi)
    {
        try {
            $maquetteData = $maquetteApi->getApartment($apartmentId);
        } catch (ConnectionException $exception) {
            report($exception);

            abort(503, 'Le service de la maquette est momentanément indisponible.');
        } catch (UnexpectedValueException $exception) {
            report($exception);

            abort(502, 'Le service de la maquette a retourné des données invalides.');
        } catch (RuntimeException $exception) {
            report($exception);

            abort(503, 'Impossible de récupérer les informations de la maquette.');
        }

        if ($maquetteData === null) {
            abort(404, 'Aucun appartement correspondant à cet identifiant n’existe dans la maquette.');
        }

        // The provider's reference must match the CRM's unique properties.reference.
        // We deliberately do not create or update a property here.
        $property = Property::published()
            ->where('reference', $maquetteData['reference'])
            ->with(['phase.project', 'propertyType', 'propertyStatus', 'images', 'coverImage'])
            ->first();

        if (! $property) {
            abort(404, 'Cet appartement existe dans la maquette, mais il n’est pas associé à un Bien publié dans le CRM.');
        }

        return view('public.properties.show', compact('property', 'maquetteData'));
    }
}