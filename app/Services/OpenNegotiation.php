<?php

namespace App\Services;

use App\Enums\NegotiationStage;
use App\Models\Lead;
use App\Models\Negotiation;
use App\Models\User;

class OpenNegotiation
{
    public function open(Lead $lead, ?int $propertyId, ?User $user, ?string $note = null): Negotiation
    {
        $negotiation = $lead->negotiations()->create([
            'property_id' => $propertyId,
            'stage' => NegotiationStage::New,
            'notes' => null,
        ]);

        $body = trim((string) $note);

        $negotiation->histories()->create([
            'user_id' => $user?->id,
            'from_stage' => null,
            'to_stage' => NegotiationStage::New,
            'body' => $body === '' ? 'Negociação aberta.' : $body,
        ]);

        return $negotiation;
    }
}
