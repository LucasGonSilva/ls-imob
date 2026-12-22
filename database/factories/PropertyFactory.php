<?php

namespace Database\Factories;

use App\Enums\PropertyAvailability;
use App\Enums\PropertyCategory;
use App\Enums\PropertyPurpose;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = 'CS-'.fake()->unique()->numerify('####');
        $title = 'Casa de teste '.fake()->unique()->numerify('###');

        return [
            'code' => $code,
            'title' => $title,
            'slug' => Str::slug($title.' '.$code),
            'description' => 'Descrição usada apenas em teste.',
            'category' => PropertyCategory::House,
            'purpose' => PropertyPurpose::Sale,
            'availability' => PropertyAvailability::Available,
            'sale_price' => 350000,
            'rent_price' => null,
            'address' => 'Rua de teste, 10',
            'neighborhood' => 'Centro',
            'city' => 'Campinas',
            'state' => 'SP',
            'details' => [
                'bedrooms' => 3,
                'bathrooms' => 2,
            ],
            'is_published' => false,
            'is_featured' => false,
            'published_at' => null,
        ];
    }
}
