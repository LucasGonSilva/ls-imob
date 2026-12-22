<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Support\PublicPropertyPresenter;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function show(Property $property, PublicPropertyPresenter $properties): Response
    {
        $property->load(['images', 'features']);

        return Inertia::render('Property', [
            'property' => $properties->page($property),
        ]);
    }
}
