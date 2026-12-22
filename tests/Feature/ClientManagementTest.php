<?php

namespace Tests\Feature;

use App\Enums\ContactOrigin;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_manage_clients(): void
    {
        $client = Client::factory()->create();

        $this->get('/painel/clientes')->assertRedirect(route('login'));
        $this->post('/painel/clientes', $this->payload())->assertRedirect(route('login'));
        $this->get(route('panel.clients.show', $client))->assertRedirect(route('login'));
    }

    public function test_broker_and_admin_can_manage_clients(): void
    {
        $client = Client::factory()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->create()] as $user) {
            $this->assertTrue($user->can('viewAny', Client::class));
            $this->assertTrue($user->can('view', $client));
            $this->assertTrue($user->can('create', Client::class));
            $this->assertTrue($user->can('update', $client));
            $this->assertTrue($user->can('delete', $client));
        }
    }

    public function test_a_broker_can_register_and_search_a_client(): void
    {
        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/clientes', $this->payload())
            ->assertRedirect();

        $client = Client::query()->where('name', 'Marina Costa')->firstOrFail();

        $this->assertSame(ContactOrigin::Referral, $client->origin);
        $this->assertSame('300000.00', $client->price_min);
        $this->assertSame('450000.00', $client->price_max);

        Client::factory()->create(['name' => 'Outra Pessoa']);

        $this->actingAs($broker)
            ->get('/painel/clientes?q=Marina')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Contacts/Index')
                ->where('kind', 'client')
                ->has('people.data', 1)
                ->where('people.data.0.name', 'Marina Costa'));
    }

    public function test_client_form_reports_the_required_fields_and_the_price_range(): void
    {
        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/clientes', [])
            ->assertSessionHasErrors([
                'name' => 'Informe o nome.',
                'phone' => 'Informe um telefone.',
                'origin' => 'Selecione a origem.',
            ]);

        $this->actingAs($broker)
            ->post('/painel/clientes', $this->payload([
                'origin' => 'carta',
                'price_min' => '500000',
                'price_max' => '100000',
            ]))
            ->assertSessionHasErrors([
                'origin' => 'Selecione a origem.',
                'price_min' => 'O valor mínimo não pode ser maior que o máximo.',
            ]);
    }

    public function test_updating_contact_data_is_written_to_the_history(): void
    {
        $broker = User::factory()->create();
        $client = Client::factory()->create([
            'name' => 'Marina Costa',
            'phone' => '11988887777',
        ]);

        $this->actingAs($broker)
            ->put(route('panel.clients.update', $client), $this->payload([
                'phone' => '11900001111',
            ]))
            ->assertRedirect(route('panel.clients.show', $client));

        $this->assertDatabaseHas('contact_histories', [
            'client_id' => $client->id,
            'user_id' => $broker->id,
            'body' => 'Dados de contato atualizados.',
        ]);

        $this->actingAs($broker)
            ->post(route('panel.clients.history.store', $client), [
                'body' => 'Ligou pedindo casas no Centro.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Anotação registrada.');

        $this->assertDatabaseHas('contact_histories', [
            'client_id' => $client->id,
            'body' => 'Ligou pedindo casas no Centro.',
        ]);
    }

    public function test_a_deleted_client_leaves_the_list_and_keeps_the_history(): void
    {
        $broker = User::factory()->create();
        $client = Client::factory()->create(['name' => 'Marina Costa']);

        $this->actingAs($broker)
            ->post(route('panel.clients.history.store', $client), ['body' => 'Primeiro contato.'])
            ->assertRedirect();

        $this->actingAs($broker)
            ->delete(route('panel.clients.destroy', $client))
            ->assertRedirect(route('panel.clients.index'));

        $this->assertSoftDeleted($client);
        $this->assertDatabaseHas('contact_histories', [
            'client_id' => $client->id,
            'body' => 'Primeiro contato.',
        ]);

        $this->actingAs($broker)
            ->get('/painel/clientes')
            ->assertOk()
            ->assertDontSee('Marina Costa');

        $this->actingAs($broker)
            ->get(route('panel.clients.show', $client))
            ->assertNotFound();
    }

    public function test_the_public_site_does_not_expose_clients(): void
    {
        Client::factory()->create(['name' => 'Cliente que não pode vazar']);

        $this->get('/')->assertOk()->assertDontSee('Cliente que não pode vazar');
        $this->get('/imoveis')->assertOk()->assertDontSee('Cliente que não pode vazar');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Marina Costa',
            'phone' => '(19) 98888-7777',
            'whatsapp' => '19988887777',
            'email' => 'marina@example.com',
            'origin' => 'indicacao',
            'price_min' => '300000,00',
            'price_max' => '450000',
            'notes' => 'Procura casa térrea.',
        ], $overrides);
    }
}
