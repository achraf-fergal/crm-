<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Project;
use App\Models\Property;

class HomeController extends Controller
{
    /**
     * Page d'accueil du portail public.
     */
    public function index()
    {
        $featuredProjects = Project::published()
            ->featured()
            ->with(['phases' => function ($query) {
                $query->published();
            }])
            ->limit(6)
            ->get();

        $featuredProperties = Property::published()
            ->available()
            ->featured()
            ->with(['phase.project', 'propertyType', 'coverImage'])
            ->limit(6)
            ->get();

        $stats = [
            'projects' => Project::published()->count(),
            'properties' => Property::published()->available()->count(),
            'clients' => Client::count(),
        ];

        return view('public.home', compact('featuredProjects', 'featuredProperties', 'stats'));
    }
}
