<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Project;

class AboutController extends Controller
{
    public function index()
    {
        $featuredProjects = Project::published()
            ->where('is_featured', true)
            ->take(3)
            ->get();

        return view('public.about', compact('featuredProjects'));
    }
}
