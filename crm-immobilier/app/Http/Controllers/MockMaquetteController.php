<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Services\MaquettePropertyLookupService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\View\View;
use JsonException;

class MockMaquetteController extends Controller
{
    public function index(Request $request, MaquettePropertyLookupService $lookup): View
    {
        $codeBien = null;
        $responsePayload = null;
        $responseJson = null;
        $errorMessage = null;

        if ($request->query->has('code_bien')) {
            $validated = $request->validate([
                'code_bien' => ['required', 'string', 'max:50'],
            ]);
            $codeBien = trim($validated['code_bien']);

            try {
                $property = $lookup->findForUser($codeBien, $request->user());
                $responsePayload = [
                    'success' => true,
                    'data' => $lookup->toMaquetteData($property),
                ];
                $responseJson = json_encode(
                    $responsePayload,
                    JSON_PRETTY_PRINT
                        | JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_HEX_TAG
                        | JSON_HEX_AMP
                        | JSON_HEX_APOS
                        | JSON_HEX_QUOT
                        | JSON_THROW_ON_ERROR
                );
            } catch (ModelNotFoundException) {
                $errorMessage = 'Aucun bien CRM ne correspond à ce CodeBien.';
            } catch (JsonException) {
                report(new JsonException('Unable to format the Maquette property response.'));
                $errorMessage = 'La réponse JSON n’a pas pu être préparée.';
            }
        }

        return view('maquette-mock.index', compact(
            'codeBien',
            'responsePayload',
            'responseJson',
            'errorMessage'
        ));
    }
}
