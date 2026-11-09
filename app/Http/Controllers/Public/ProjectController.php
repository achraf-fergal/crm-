<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Phase;
use App\Models\Project;

class ProjectController extends Controller
{
    /**
     * Liste des projets publiés sur le portail public.
     */
    public function index()
    {
        $projects = Project::published()
            ->with([
                'coverImage',
                'phases' => function ($query) {
                    $query->published();
                },
            ])
            ->orderByDesc('is_featured')
            ->orderBy('label')
            ->paginate(12);

        return view('public.projects.index', compact('projects'));
    }

    /**
     * Détail d'un projet publié, identifié par sa référence.
     */
    public function show(string $reference)
    {
        $project = Project::published()
            ->with(['coverImage', 'images'])
            ->where('reference', $reference)
            ->firstOrFail();

        $phases = Phase::published()
            ->where('project_id', $project->id)
            ->with(['properties' => function ($query) {
                $query->published()
                    ->with(['propertyType', 'coverImage'])
                    ->orderBy('title');
            }])
            ->orderBy('name')
            ->get();

        return view('public.projects.show', compact('project', 'phases'));
    }
}
