<?php

namespace App\Http\Controllers\Public;

use App\Enums\PropertyCategory;
use App\Enums\PropertyPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CatalogRequest;
use App\Models\Property;
use App\Services\PublicCatalog;
use App\Support\PublicPropertyPresenter;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(CatalogRequest $request, PublicCatalog $catalog, PublicPropertyPresenter $properties): Response
    {
        $filters = $request->validated();
        $page = $catalog->paginate($filters);

        return Inertia::render('Catalog', [
            'filters' => [
                'q' => $filters['q'] ?? '',
                'category' => $filters['category'] ?? '',
                'purpose' => $filters['purpose'] ?? '',
                'city' => $filters['city'] ?? '',
                'price_min' => $filters['price_min'] ?? '',
                'price_max' => $filters['price_max'] ?? '',
            ],
            'categories' => collect(PropertyCategory::cases())->map(fn (PropertyCategory $category): array => [
                'value' => $category->value,
                'label' => $category->label(),
            ])->values(),
            'purposes' => collect(PropertyPurpose::cases())->map(fn (PropertyPurpose $purpose): array => [
                'value' => $purpose->value,
                'label' => $purpose->label(),
            ])->values(),
            'cities' => $catalog->cities(),
            'properties' => $page->through(fn (Property $property): array => $properties->card($property)),
            'url' => route('public.catalog'),
        ]);
    }
}
