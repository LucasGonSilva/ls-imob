<?php

namespace Tests\Feature;

use App\Enums\NegotiationStage;
use App\Models\Lead;
use App\Models\Negotiation;
use App\Models\NegotiationHistory;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NegotiationFunnelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_manage_negotiations(): void
    {
        $negotiation = Negotiation::factory()->create();

        $this->get('/painel/negociacoes')->assertRedirect(route('login'));
        $this->post('/painel/negociacoes', [])->assertRedirect(route('login'));
        $this->get(route('panel.negotiations.show', $negotiation))->assertRedirect(route('login'));
    }

    public function test_a_site_message_opens_a_negotiation(): void
    {
        $property = Property::factory()->create([
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->post('/interesse', [
            'name' => 'Ana Souza',
            'phone' => '11988887777',
            'message' => 'Quero visitar.',
            'property_id' => $property->id,
        ])->assertRedirect();

        $lead = Lead::query()->where('name', 'Ana Souza')->firstOrFail();
        $negotiation = $lead->negotiations()->firstOrFail();

        $this->assertSame(NegotiationStage::New, $negotiation->stage);
        $this->assertSame($property->id, $negotiation->property_id);

        $history = $negotiation->histories()->firstOrFail();
        $this->assertNull($history->from_stage);
        $this->assertSame(NegotiationStage::New, $history->to_stage);
        $this->assertSame('Negociação aberta.', $history->body);
        $this->assertNull($history->user_id);
    }

    public function test_the_honeypot_does_not_open_a_negotiation(): void
    {
        $property = Property::factory()->create([
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->post('/interesse', [
            'name' => 'Robô',
            'phone' => '11988887777',
            'property_id' => $property->id,
            'hp_field' => 'empresa',
        ])->assertRedirect();

        $this->assertSame(0, Lead::query()->count());
        $this->assertSame(0, Negotiation::query()->count());
    }

    public function test_a_broker_moves_the_stage_and_keeps_the_history(): void
    {
        $broker = User::factory()->create();
        $negotiation = Negotiation::factory()->create(['stage' => NegotiationStage::New]);

        $this->actingAs($broker)
            ->from(route('panel.negotiations.show', $negotiation))
            ->patch(route('panel.negotiations.stage', $negotiation), [
                'stage' => 'em_atendimento',
                'body' => 'Ligou e pediu visita.',
            ])
            ->assertRedirect(route('panel.negotiations.show', $negotiation))
            ->assertSessionHas('success', 'Etapa atualizada.');

        $negotiation->refresh();
        $this->assertSame(NegotiationStage::InService, $negotiation->stage);
        $this->assertNull($negotiation->closed_at);

        $history = $negotiation->histories()->firstOrFail();
        $this->assertSame(NegotiationStage::New, $history->from_stage);
        $this->assertSame(NegotiationStage::InService, $history->to_stage);
        $this->assertSame($broker->id, $history->user_id);
        $this->assertSame('Ligou e pediu visita.', $history->body);

        $this->actingAs($broker)
            ->patch(route('panel.negotiations.stage', $negotiation), [
                'stage' => 'em_atendimento',
            ])
            ->assertSessionHasErrors(['stage' => 'Escolha outra etapa.']);

        $this->assertSame(1, NegotiationHistory::query()->count());
    }

    public function test_closing_and_reopening_a_negotiation_updates_the_date(): void
    {
        $broker = User::factory()->create();
        $negotiation = Negotiation::factory()->create(['stage' => NegotiationStage::Negotiating]);

        $this->actingAs($broker)
            ->patch(route('panel.negotiations.stage', $negotiation), ['stage' => 'fechado'])
            ->assertRedirect();

        $this->assertNotNull($negotiation->refresh()->closed_at);

        $this->actingAs($broker)
            ->patch(route('panel.negotiations.stage', $negotiation), ['stage' => 'em_atendimento'])
            ->assertRedirect();

        $negotiation->refresh();
        $this->assertSame(NegotiationStage::InService, $negotiation->stage);
        $this->assertNull($negotiation->closed_at);
        $this->assertDatabaseHas('negotiation_histories', [
            'negotiation_id' => $negotiation->id,
            'body' => 'Etapa alterada para Em atendimento.',
        ]);
    }

    public function test_the_funnel_can_be_filtered_by_stage(): void
    {
        $broker = User::factory()->create();
        Negotiation::factory()->create([
            'stage' => NegotiationStage::InService,
            'notes' => 'Negociação em atendimento',
        ]);
        Negotiation::factory()->create([
            'stage' => NegotiationStage::New,
            'notes' => 'Negociação nova',
        ]);

        $this->actingAs($broker)
            ->get('/painel/negociacoes?stage=em_atendimento')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Negotiations/Index')
                ->where('filters.stage', 'em_atendimento')
                ->has('negotiations.data', 1)
                ->where('negotiations.data.0.notes', 'Negociação em atendimento'));
    }

    public function test_a_deleted_negotiation_leaves_the_funnel_and_keeps_the_history(): void
    {
        $broker = User::factory()->create();
        $negotiation = Negotiation::factory()->create(['notes' => 'Nota secreta da negociação']);
        $negotiation->histories()->create([
            'user_id' => $broker->id,
            'from_stage' => null,
            'to_stage' => NegotiationStage::New,
            'body' => 'Negociação aberta.',
        ]);

        $this->actingAs($broker)
            ->delete(route('panel.negotiations.destroy', $negotiation))
            ->assertRedirect(route('panel.negotiations.index'));

        $this->assertSoftDeleted($negotiation);

        $this->actingAs($broker)
            ->get(route('panel.negotiations.show', $negotiation))
            ->assertNotFound();

        $this->actingAs($broker)
            ->get('/painel/negociacoes')
            ->assertDontSee('Nota secreta da negociação');

        $this->assertDatabaseHas('negotiation_histories', [
            'negotiation_id' => $negotiation->id,
            'body' => 'Negociação aberta.',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Nota secreta da negociação');

        $this->get('/imoveis')
            ->assertOk()
            ->assertDontSee('Nota secreta da negociação');
    }

    public function test_creating_a_lead_opens_one_negotiation_for_the_first_property(): void
    {
        $broker = User::factory()->create();
        $first = Property::factory()->create();
        $second = Property::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/interessados', [
                'name' => 'Ana Souza',
                'phone' => '11988887777',
                'whatsapp' => '',
                'email' => '',
                'origin' => 'telefone',
                'price_min' => '',
                'price_max' => '',
                'notes' => '',
                'property_ids' => [$first->id, $second->id],
            ])
            ->assertRedirect();

        $lead = Lead::query()->where('name', 'Ana Souza')->firstOrFail();
        $this->assertSame(1, $lead->negotiations()->count());

        $negotiation = $lead->negotiations()->firstOrFail();
        $this->assertSame(NegotiationStage::New, $negotiation->stage);
        $this->assertSame($first->id, $negotiation->property_id);
        $this->assertSame($broker->id, $negotiation->histories()->firstOrFail()->user_id);
    }
}
