<?php

namespace Database\Factories;

use App\Enums\ContactOrigin;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => null,
            'name' => 'Interessado '.fake()->unique()->numerify('###'),
            'phone' => '11977776666',
            'whatsapp' => null,
            'email' => null,
            'message' => null,
            'notes' => null,
            'origin' => ContactOrigin::Site,
            'price_min' => null,
            'price_max' => null,
        ];
    }
}
