<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Phase;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\MaquetteApiService;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    /**
     * Liste des biens publiés et disponibles sur le portail public.
     */
    public function index(Request $request)
    {
        $filters = $request->only([
            'project',
            'phase',
            'type',
            'status',
            'city',
            'price_min',
            'price_max',
            'surface_min',
            'surface_max',
            'sort',
            'search',
        ]);

        $query = Property::published()
            ->with(['phase.project', 'propertyType', 'propertyStatus', 'coverImage', 'maquetteApiConnection']);

        // Par défaut, on affiche uniquement les biens disponibles sur le portail public.
        if (! $request->filled('status')) {
            $query->available();
        }

        if ($request->filled('project')) {
            $query->whereHas('phase.project', fn ($q) => $q->where('projects.id', $request->input('project')));
        }

        if ($request->filled('phase')) {
            $query->where('phase_id', $request->input('phase'));
        }

        if ($request->filled('type')) {
            $query->where('property_type_id', $request->input('type'));
        }

        if ($request->filled('status')) {
            $query->whereHas('propertyStatus', fn ($q) => $q->where('property_statuses.id', $request->input('status')));
        }

        if ($request->filled('city')) {
            $query->whereHas('phase.project', fn ($q) => $q->where('projects.city', $request->input('city')));
        }

        if ($request->filled('price_min')) {
            $query->where('price', '>=', $request->input('price_min'));
        }

        if ($request->filled('price_max')) {
            $query->where('price', '<=', $request->input('price_max'));
        }

        if ($request->filled('surface_min')) {
            $query->where('surface', '>=', $request->input('surface_min'));
        }

        if ($request->filled('surface_max')) {
            $query->where('surface', '<=', $request->input('surface_max'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'featured');
        match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'surface_asc' => $query->orderBy('surface', 'asc'),
            'surface_desc' => $query->orderBy('surface', 'desc'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->orderBy('title'),
        };

        $properties = $query->paginate(12)->withQueryString();

        $projects = Project::published()->orderBy('label')->pluck('label', 'id');
        $phases = collect();
        if ($request->filled('project')) {
            $phases = Phase::where('project_id', $request->input('project'))
                ->where('status', true)
                ->where('is_published', true)
                ->orderBy('name')
                ->pluck('name', 'id');
        }
        $propertyTypes = PropertyType::where('status', true)->orderBy('name')->pluck('name', 'id');
        $propertyStatuses = PropertyStatus::active()->orderBy('sort_order')->pluck('name', 'id');
        $cities = Project::published()
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->mapWithKeys(fn ($city) => [$city => $city]);

        return view('public.properties.index', compact(
            'properties',
            'filters',
            'projects',
            'phases',
            'propertyTypes',
            'propertyStatuses',
            'cities',
            'sort'
        ));
    }

    /**
     * Détail d'un bien publié, identifié par sa référence (et optionnellement sa connexion Maquette ou son projet).
     */
    public function show(Request $request, string $reference)
    {
        $connectionPublicId = trim((string) ($request->query('connection') ?: session()->pull('maquetteConnectionPublicId', '')));
        $projectReference = trim((string) $request->query('project', ''));

        $query = Property::published()
            ->with(['phase.project', 'propertyType', 'propertyStatus', 'images', 'coverImage', 'maquetteApiConnection', 'attributeValues.attribute.propertyTypes:id', 'attributeValues.attribute.options']);

        if ($connectionPublicId !== '') {
            $connection = ProjectApiConnection::query()
                ->where('public_id', $connectionPublicId)
                ->firstOrFail();

            $query->whereHas('phase', fn ($q) => $q->where('project_id', $connection->project_id))
                ->whereHas('maquetteApiConnection', fn ($q) => $q->whereKey($connection->id))
                ->where(function ($q) use ($reference) {
                    $q->where('reference', $reference)
                        ->orWhere('maquette_reference', $reference);
                });
        } elseif ($projectReference !== '') {
            $query->where('reference', $reference)
                ->whereHas('phase.project', function ($q) use ($projectReference) {
                    $q->where('projects.reference', $projectReference);
                });
        } else {
            $query->where('reference', $reference);
        }

        $matches = $query->limit(2)->get();
        if ($matches->count() > 1) {
            if ($connectionPublicId !== '' || $projectReference !== '') {
                abort(409, 'La reference correspond a plusieurs biens dans le contexte selectionne.');
            }

            return redirect()
                ->route('public.properties.index', ['search' => $reference])
                ->with('warning', 'Cette reference correspond a plusieurs biens. Selectionnez le projet souhaite.');
        }

        $property = $matches->firstOrFail();

        $maquetteData = session()->pull('maquetteData');

        if (is_array($maquetteData)) {
            $property->loadMissing(['phase.project', 'maquetteApiConnection']);

            $expectedProjectReference = $property->maquetteApiConnection?->external_project_reference
                ?: $property->phase?->project?->reference;

            $isValidMaquetteData =
                (($maquetteData['id_apartment'] ?? null) === $property->reference || ($maquetteData['id_apartment'] ?? null) === $property->maquette_reference)
                && (! $expectedProjectReference || ($maquetteData['project_reference'] ?? null) === $expectedProjectReference);

            if (! $isValidMaquetteData) {
                $maquetteData = null;
            }
        }

        // Si aucune donnée en session, tenter la résolution directe via la connexion liée au bien
        if (! is_array($maquetteData)) {
            $connection = $property->maquetteApiConnection;
            if ($connection && $connection->isPublished()) {
                try {
                    $lookupRef = $property->maquette_reference ?: $property->reference;
                    $service = app(MaquetteApiService::class);
                    $dto = $service->getApartmentData($lookupRef, $connection);
                    if ($dto) {
                        $expectedRef = $connection->external_project_reference ?: $property->phase?->project?->reference;
                        if (! $dto->project_reference || ! $expectedRef || hash_equals(trim($expectedRef), trim($dto->project_reference))) {
                            $maquetteData = $dto->toViewData();
                        }
                    }
                } catch (\Throwable $e) {
                    // Non-bloquant pour l'affichage de la page publique
                }
            }
        }

        // Résolution des plans 2D et 3D depuis public/plans
        $plan3dUrl = null;
        $plan2dUrl = null;

        $codeCandidates = array_unique(array_filter([
            $property->reference,
            $property->maquette_reference,
            preg_match('/(I[1-6][A-Za-z0-9]{2,3})/i', (string) $property->title, $m) ? strtoupper($m[1]) : null,
            preg_match('/(I[1-6][A-Za-z0-9]{2,3})/i', (string) $property->reference, $m) ? strtoupper($m[1]) : null,
            strtoupper(trim((string) $property->reference)),
            strtoupper(trim((string) $property->title)),
        ]));

        foreach ($codeCandidates as $code) {
            if (! $code || preg_match('/[\/\\\\]|\.\./', $code)) {
                continue;
            }

            if (! $plan3dUrl && file_exists(public_path("plans/{$code}_3D.jpg"))) {
                $plan3dUrl = asset("plans/{$code}_3D.jpg");
            }

            if (! $plan2dUrl && file_exists(public_path("plans/{$code}_2D.jpg"))) {
                $plan2dUrl = asset("plans/{$code}_2D.jpg");
            }

            if ($plan3dUrl && $plan2dUrl) {
                break;
            }
        }

        return view('public.properties.show', compact(
            'property',
            'maquetteData',
            'plan3dUrl',
            'plan2dUrl'
        ));
    }
}
