<?php

namespace Tests\Feature;

use App\Enums\ContactOrigin;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeadManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_manage_leads(): void
    {
        $lead = Lead::factory()->create();

        $this->get('/painel/interessados')->assertRedirect(route('login'));
        $this->post('/painel/interessados', $this->payload())->assertRedirect(route('login'));
        $this->get(route('panel.leads.show', $lead))->assertRedirect(route('login'));
    }

    public function test_a_site_message_becomes_a_lead_with_history_and_property(): void
    {
        $property = Property::factory()->create([
            'is_published' => true,
            'published_at' => now(),
            'code' => 'CS-20',
            'title' => 'Casa publicada',
        ]);

        $this->post('/interesse', [
            'name' => 'Ana Souza',
            'phone' => '11988887777',
            'message' => 'Quero visitar.',
            'property_id' => $property->id,
        ])->assertRedirect();

        $lead = Lead::query()->where('name', 'Ana Souza')->firstOrFail();

        $this->assertSame(ContactOrigin::Site, $lead->origin);
        $this->assertTrue($lead->properties()->whereKey($property->id)->exists());

        $history = $lead->histories()->firstOrFail();
        $this->assertNull($history->user_id);
        $this->assertStringContainsString('Mensagem recebida pelo site.', $history->body);
        $this->assertStringContainsString('Quero visitar.', $history->body);

        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->get('/painel/interessados')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Contacts/Index')
                ->where('kind', 'lead')
                ->where('people.data.0.name', 'Ana Souza')
                ->where('people.data.0.propertyCount', 1));
    }

    public function test_a_broker_can_link_properties_and_the_change_is_recorded(): void
    {
        $broker = User::factory()->create();
        $first = Property::factory()->create(['code' => 'CS-1']);
        $second = Property::factory()->create(['code' => 'CS-2']);
        $lead = Lead::factory()->create(['name' => 'Ana Souza', 'origin' => ContactOrigin::Phone]);
        $lead->properties()->sync([$first->id]);

        $this->actingAs($broker)
            ->put(route('panel.leads.update', $lead), $this->payload([
                'name' => 'Ana Souza',
                'origin' => 'whatsapp',
                'price_min' => '200000',
                'price_max' => '350000',
                'property_ids' => [$first->id, $second->id],
            ]))
            ->assertRedirect(route('panel.leads.show', $lead));

        $lead->refresh();
        $this->assertSame(ContactOrigin::WhatsApp, $lead->origin);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $lead->properties()->pluck('properties.id')->all());

        $this->assertDatabaseHas('contact_histories', [
            'lead_id' => $lead->id,
            'user_id' => $broker->id,
            'body' => 'Origem alterada para WhatsApp.',
        ]);
        $this->assertDatabaseHas('contact_histories', [
            'lead_id' => $lead->id,
            'body' => 'Imóveis de interesse atualizados.',
        ]);
        $this->assertSame('200000.00', $lead->price_min);
        $this->assertTrue(
            $lead->histories()->pluck('body')->contains(
                fn (string $body): bool => str_starts_with($body, 'Faixa de preço alterada para '),
            ),
        );
    }

    public function test_a_removed_property_cannot_be_linked(): void
    {
        $broker = User::factory()->create();
        $property = Property::factory()->create();
        $property->delete();

        $this->actingAs($broker)
            ->post('/painel/interessados', $this->payload([
                'property_ids' => [$property->id],
            ]))
            ->assertSessionHasErrors(['property_ids.0' => 'Selecione um imóvel cadastrado.']);

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_a_deleted_lead_leaves_the_list_and_the_public_site_stays_closed(): void
    {
        $broker = User::factory()->create();
        $lead = Lead::factory()->create(['name' => 'Interessado que não pode vazar']);

        $this->actingAs($broker)
            ->delete(route('panel.leads.destroy', $lead))
            ->assertRedirect(route('panel.leads.index'));

        $this->assertSoftDeleted($lead);

        $this->actingAs($broker)
            ->get('/painel/interessados')
            ->assertDontSee('Interessado que não pode vazar');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Interessado que não pode vazar');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ana Souza',
            'phone' => '11988887777',
            'whatsapp' => '',
            'email' => '',
            'origin' => 'telefone',
            'price_min' => '',
            'price_max' => '',
            'notes' => '',
            'property_ids' => [],
        ], $overrides);
    }
}
