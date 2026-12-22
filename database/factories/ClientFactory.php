<?php

namespace Database\Factories;

use App\Enums\ContactOrigin;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Cliente '.fake()->unique()->numerify('###'),
            'phone' => '11988887777',
            'whatsapp' => null,
            'email' => null,
            'origin' => ContactOrigin::Phone,
            'price_min' => null,
            'price_max' => null,
            'notes' => null,
        ];
    }
}
