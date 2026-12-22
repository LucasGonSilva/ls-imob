<?php

namespace Database\Factories;

use App\Models\Broker;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Broker>
 */
class BrokerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'manager_user_id' => null,
            'cpf' => null,
            'birth_date' => null,
            'phone' => '11988887777',
            'whatsapp' => null,
            'address' => null,
            'photo_path' => null,
            'creci_number' => fake()->unique()->numerify('#####'),
            'creci_state' => 'SP',
            'hired_at' => '2026-01-15',
            'employment_type' => null,
            'commission_percent' => '6.00',
            'notes' => null,
        ];
    }
}
