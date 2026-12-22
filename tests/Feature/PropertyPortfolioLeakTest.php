<?php

namespace Tests\Feature;

use App\Enums\ContactOrigin;
use App\Models\Lead;
use App\Models\Negotiation;
use App\Models\Property;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PropertyPortfolioLeakTest extends TestCase
{
    use RefreshDatabase;

    public function test_another_broker_does_not_see_a_private_property_title_on_crm_screens(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $property = Property::factory()->create([
            'user_id' => $owner->id,
            'code' => 'CS-PRIV',
            'title' => 'Casa reservada',
        ]);
        $lead = Lead::factory()->create([
            'name' => 'Ana Souza',
            'origin' => ContactOrigin::Phone,
            'property_id' => $property->id,
            'message' => 'Quero visitar.',
        ]);
        $lead->properties()->sync([$property->id]);
        $visit = Visit::factory()->create([
            'lead_id' => $lead->id,
            'client_id' => null,
            'property_id' => $property->id,
            'user_id' => $owner->id,
        ]);
        $negotiation = Negotiation::factory()->create([
            'lead_id' => $lead->id,
            'property_id' => $property->id,
        ]);

        $this->actingAs($other)
            ->get(route('panel.leads.show', $lead))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('record.inquiry.title', 'Imóvel de outra carteira')
                ->where('record.inquiry.code', null)
                ->where('record.properties.0.title', 'Imóvel de outra carteira')
                ->where('record.properties.0.id', null));

        $this->actingAs($other)
            ->get('/painel/visitas?when=todas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('visits.data.0.property.title', 'Imóvel de outra carteira')
                ->where('visits.data.0.property.code', null));

        $this->actingAs($other)
            ->get(route('panel.visits.show', $visit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('visit.property.title', 'Imóvel de outra carteira')
                ->where('visit.property.id', null));

        $this->actingAs($other)
            ->get('/painel/negociacoes')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('negotiations.data.0.property.title', 'Imóvel de outra carteira')
                ->where('negotiations.data.0.propertyId', null));

        $this->actingAs($other)
            ->get(route('panel.negotiations.show', $negotiation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('negotiation.property.title', 'Imóvel de outra carteira'));

        $this->actingAs($owner)
            ->get(route('panel.visits.show', $visit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('visit.property.title', 'Casa reservada')
                ->where('visit.property.code', 'CS-PRIV'));
    }

    public function test_saving_keeps_a_private_property_link_the_broker_cannot_see(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $property = Property::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Casa reservada',
        ]);
        $lead = Lead::factory()->create([
            'name' => 'Ana Souza',
            'phone' => '11988887777',
            'origin' => ContactOrigin::Phone,
        ]);
        $lead->properties()->sync([$property->id]);
        $visit = Visit::factory()->create([
            'lead_id' => $lead->id,
            'client_id' => null,
            'property_id' => $property->id,
            'user_id' => $owner->id,
            'scheduled_at' => '2026-12-20 15:00:00',
        ]);
        $negotiation = Negotiation::factory()->create([
            'lead_id' => $lead->id,
            'property_id' => $property->id,
        ]);

        $this->actingAs($other)
            ->put(route('panel.leads.update', $lead), [
                'name' => 'Ana Souza',
                'phone' => '11988887777',
                'whatsapp' => '',
                'email' => '',
                'origin' => 'telefone',
                'price_min' => '',
                'price_max' => '',
                'notes' => 'Retorno combinado.',
                'property_ids' => [],
            ])
            ->assertRedirect(route('panel.leads.show', $lead));

        $this->assertTrue($lead->properties()->whereKey($property->id)->exists());
        $this->assertSame('Retorno combinado.', $lead->refresh()->notes);

        $this->actingAs($other)
            ->put(route('panel.visits.update', $visit), [
                'person' => 'lead:'.$lead->id,
                'property_id' => $property->id,
                'scheduled_date' => '2026-12-21',
                'scheduled_time' => '16:00',
                'status' => 'agendada',
                'notes' => 'Levar a planta.',
            ])
            ->assertRedirect(route('panel.visits.show', $visit));

        $visit->refresh();
        $this->assertSame($property->id, $visit->property_id);
        $this->assertSame('Levar a planta.', $visit->notes);

        $this->actingAs($other)
            ->put(route('panel.negotiations.update', $negotiation), [
                'lead_id' => $lead->id,
                'property_id' => $property->id,
                'notes' => 'Aguardando retorno.',
            ])
            ->assertRedirect(route('panel.negotiations.show', $negotiation));

        $negotiation->refresh();
        $this->assertSame($property->id, $negotiation->property_id);
        $this->assertSame('Aguardando retorno.', $negotiation->notes);
    }
}
