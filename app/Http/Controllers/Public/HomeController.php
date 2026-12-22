<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicCatalog;
use App\Support\PublicPropertyPresenter;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(PublicCatalog $catalog, PublicPropertyPresenter $properties): Response
    {
        $highlights = $catalog->highlights();

        return Inertia::render('Home', [
            'heading' => $highlights->contains(fn ($property) => $property->is_featured)
                ? 'Destaques'
                : 'Imóveis disponíveis',
            'properties' => $highlights->map(fn ($property) => $properties->card($property))->values(),
            'url' => route('public.home'),
        ]);
    }
}
