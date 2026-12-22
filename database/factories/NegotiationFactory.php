<?php

namespace Database\Factories;

use App\Enums\NegotiationStage;
use App\Models\Lead;
use App\Models\Negotiation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Negotiation>
 */
class NegotiationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'property_id' => null,
            'stage' => NegotiationStage::New,
            'notes' => null,
            'closed_at' => null,
        ];
    }
}
