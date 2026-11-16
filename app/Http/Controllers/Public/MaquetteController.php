<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\MaquettePropertyResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MaquetteController extends Controller
{
    /**
     * Resolve the apartment from Maquette & CRM, flash maquette data to session,
     * and redirect to the public property detail page.
     */
    public function show(
        Request $request,
        string $apartmentId,
        MaquettePropertyResolver $resolver
    ): RedirectResponse {
        $user = $request->user();

        abort_unless(
            $user !== null,
            401
        );

        abort_unless(
            (bool) $user->status,
            403,
            'Votre compte est désactivé.'
        );

        /*
        |--------------------------------------------------------------------------
        | Resolve apartment from Maquette and CRM
        |--------------------------------------------------------------------------
        */
        $resolved = $resolver->resolve($apartmentId);

        session()->put('maquetteData', $resolved['maquetteViewData']);

        return redirect()->route('public.properties.show', [
            'reference' => $resolved['property']->reference,
        ]);
    }
}
