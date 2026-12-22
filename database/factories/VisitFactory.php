<?php

namespace Database\Factories;

use App\Enums\VisitStatus;
use App\Models\Client;
use App\Models\Property;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'lead_id' => null,
            'property_id' => Property::factory(),
            'user_id' => User::factory(),
            'scheduled_at' => now()->addDay(),
            'status' => VisitStatus::Scheduled,
            'notes' => null,
        ];
    }
}
