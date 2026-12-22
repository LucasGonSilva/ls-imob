<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Broker;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PropertyPortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_broker_keeps_a_new_property_and_cannot_pass_it_to_someone_else(): void
    {
        $broker = User::factory()->create(['name' => 'Marina']);
        $other = User::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->house(['code' => 'CS-501', 'user_id' => $other->id]))
            ->assertSessionHasErrors('user_id');

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->house(['code' => 'CS-501']))
            ->assertRedirect();

        $property = Property::query()->where('code', 'CS-501')->firstOrFail();

        $this->assertSame($broker->id, $property->user_id);

        $this->actingAs($broker)
            ->put(route('panel.properties.update', $property), $this->house([
                'code' => 'CS-501',
                'user_id' => $other->id,
            ]))
            ->assertSessionHasErrors('user_id');

        $this->assertSame($broker->id, $property->refresh()->user_id);
    }

    public function test_another_broker_cannot_see_a_private_property_and_the_public_catalog_can(): void
    {
        $owner = User::factory()->create(['name' => 'Marina']);
        $other = User::factory()->create();
        $property = Property::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Casa reservada',
            'slug' => 'casa-reservada',
            'is_published' => true,
            'published_at' => now(),
        ]);
        $pool = Property::factory()->create(['title' => 'Casa do escritório']);

        $this->actingAs($other)
            ->get(route('panel.properties.show', $property))
            ->assertForbidden();

        $this->actingAs($other)
            ->get('/painel/imoveis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('properties.data', function (mixed $rows) use ($pool): bool {
                    $titles = collect($rows)->pluck('title');

                    return $titles->contains($pool->title) && $titles->doesntContain('Casa reservada');
                }));

        $this->actingAs($owner)
            ->get('/painel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.properties', 2)
                ->where('latestProperties', fn (mixed $rows): bool => collect($rows)->pluck('title')->contains('Casa reservada')));

        $this->actingAs($other)
            ->get('/painel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.properties', 1)
                ->where('latestProperties', fn (mixed $rows): bool => collect($rows)->pluck('title')->doesntContain('Casa reservada')));

        $this->get('/imoveis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('properties.data', fn (mixed $rows): bool => collect($rows)->pluck('title')->contains('Casa reservada')));

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('panel.properties.show', $property))
            ->assertOk();
    }

    public function test_a_shared_broker_can_edit_but_cannot_delete(): void
    {
        $owner = User::factory()->create(['name' => 'Marina']);
        $other = User::factory()->create(['name' => 'Paulo']);
        $property = Property::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Casa reservada',
            'code' => 'CS-880',
        ]);
        $property->shares()->attach($other->id);

        $this->actingAs($other)
            ->get(route('panel.properties.show', $property))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('property.canDelete', false)
                ->where('property.responsible', 'Marina')
                ->where('property.sharedWith', ['Paulo']));

        $this->actingAs($other)
            ->put(route('panel.properties.update', $property), $this->house([
                'code' => 'CS-880',
                'title' => 'Casa compartilhada',
            ]))
            ->assertRedirect()
            ->assertSessionHas('success', 'Imóvel atualizado.');

        $property->refresh();

        $this->assertSame('Casa compartilhada', $property->title);
        $this->assertTrue($property->shares()->whereKey($other->id)->exists());

        $this->actingAs($other)
            ->delete(route('panel.properties.destroy', $property))
            ->assertForbidden();

        $this->assertNull($property->refresh()->deleted_at);
    }

    public function test_a_manager_sees_the_properties_of_the_brokers_they_manage(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager, 'name' => 'Helena']);
        $broker = User::factory()->create();
        $outsider = User::factory()->create(['role' => UserRole::Manager]);
        Broker::factory()->create([
            'user_id' => $broker->id,
            'manager_user_id' => $manager->id,
        ]);
        $property = Property::factory()->create([
            'user_id' => $broker->id,
            'title' => 'Casa da equipe',
        ]);

        $this->actingAs($manager)
            ->get(route('panel.properties.show', $property))
            ->assertOk();

        $this->actingAs($outsider)
            ->get(route('panel.properties.show', $property))
            ->assertForbidden();
    }

    public function test_an_unassigned_property_stays_in_the_office_pool(): void
    {
        $admin = User::factory()->admin()->create();
        $broker = User::factory()->create();

        $this->actingAs($admin)
            ->post('/painel/imoveis', $this->house(['code' => 'CS-700']))
            ->assertRedirect();

        $property = Property::query()->where('code', 'CS-700')->firstOrFail();

        $this->assertNull($property->user_id);

        $this->actingAs($broker)
            ->delete(route('panel.properties.destroy', $property))
            ->assertRedirect(route('panel.properties.index'));

        $this->assertSoftDeleted($property);
    }

    public function test_a_hidden_property_cannot_be_attached_to_a_visit_lead_or_negotiation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $property = Property::factory()->create(['user_id' => $owner->id]);
        $client = Client::factory()->create();
        $lead = Lead::factory()->create();

        $this->actingAs($other)
            ->post('/painel/visitas', [
                'person' => 'client:'.$client->id,
                'property_id' => $property->id,
                'scheduled_date' => '2026-12-20',
                'scheduled_time' => '15:00',
                'status' => 'agendada',
            ])
            ->assertSessionHasErrors(['property_id' => 'Selecione um imóvel da sua carteira.']);

        $this->actingAs($other)
            ->post('/painel/interessados', [
                'name' => 'Ana Souza',
                'phone' => '11988887777',
                'whatsapp' => '',
                'email' => '',
                'origin' => 'telefone',
                'price_min' => '',
                'price_max' => '',
                'notes' => '',
                'property_ids' => [$property->id],
            ])
            ->assertSessionHasErrors(['property_ids.0' => 'Selecione um imóvel da sua carteira.']);

        $this->actingAs($other)
            ->post('/painel/negociacoes', [
                'lead_id' => $lead->id,
                'property_id' => $property->id,
                'notes' => '',
            ])
            ->assertSessionHasErrors(['property_id' => 'Selecione um imóvel da sua carteira.']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function house(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Imóvel de teste',
            'description' => 'Descrição do imóvel de teste.',
            'category' => 'casa',
            'purpose' => 'venda',
            'availability' => 'disponivel',
            'sale_price' => '450000',
            'address' => 'Rua das Acácias, 120',
            'neighborhood' => 'Centro',
            'city' => 'Campinas',
            'state' => 'SP',
            'details' => [
                'bedrooms' => 3,
                'bathrooms' => 2,
            ],
            'features' => ['Quintal'],
        ], $overrides);
    }
}
