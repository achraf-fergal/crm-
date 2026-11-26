<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ProjectApiConnection;
use App\Services\MaquettePropertyResolver;
use Illuminate\Http\RedirectResponse;

class MaquetteController extends Controller
{
    /**
     * Resolve apartment from a specific ProjectApiConnection public_id.
     */
    public function showConnection(
        string $connectionPublicId,
        string $apartmentId,
        MaquettePropertyResolver $resolver
    ): RedirectResponse {
        $connection = ProjectApiConnection::where('public_id', $connectionPublicId)->first();
        abort_unless($connection !== null, 404, 'Connexion Maquette introuvable.');

        $resolved = $resolver->resolve($apartmentId, false, $connection);

        session()->put('maquetteData', $resolved['maquetteViewData']);
        session()->put('maquetteConnectionPublicId', $connection->public_id);

        return redirect()->route('public.properties.show', [
            'reference' => $resolved['property']->reference,
            'connection' => $connection->public_id,
        ]);
    }

    /**
     * Resolve the apartment from legacy route (without connection ID).
     */
    public function show(
        string $apartmentId,
        MaquettePropertyResolver $resolver
    ): RedirectResponse {
        $resolved = $resolver->resolve($apartmentId);

        session()->put('maquetteData', $resolved['maquetteViewData']);
        $redirectParams = [
            'reference' => $resolved['property']->reference,
        ];
        if ($resolved['connection']) {
            session()->put('maquetteConnectionPublicId', $resolved['connection']->public_id);
            $redirectParams['connection'] = $resolved['connection']->public_id;
        }

        return redirect()->route('public.properties.show', $redirectParams);
    }
}
