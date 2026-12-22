<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Broker;
use App\Models\BrokerActivity;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BrokerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_the_broker_list(): void
    {
        $this->get('/painel/corretores')->assertRedirect('/login');
    }

    public function test_admin_registers_a_broker_and_lists_the_profile(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/painel/corretores', $this->payload())
            ->assertRedirect();

        $broker = Broker::query()->with('user')->firstOrFail();
        $this->assertSame('Ana Corretores', $broker->user->name);
        $this->assertSame('ana.corretora@example.com', $broker->user->email);
        $this->assertSame(UserRole::Broker, $broker->user->role);
        $this->assertSame('5.50', $broker->commission_percent);
        $this->assertTrue($broker->user->isActive());
        $this->assertDatabaseHas('broker_activities', [
            'broker_id' => $broker->id,
            'action' => 'created',
        ]);

        $this->actingAs($admin)
            ->get('/painel/corretores')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Brokers/Index')
                ->where('brokers.total', 1)
                ->where('brokers.data.0.name', 'Ana Corretores'));

        $this->actingAs($admin)
            ->get(route('panel.brokers.show', $broker))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Brokers/Show')
                ->where('broker.creci', '12345/SP')
                ->where('broker.email', 'ana.corretora@example.com')
                ->missing('broker.password'));
    }

    public function test_registration_validates_required_fields_email_and_creci(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'ana.corretora@example.com']);
        Broker::factory()->create([
            'creci_number' => '12345',
            'creci_state' => 'SP',
        ]);

        $this->actingAs($admin)
            ->from('/painel/corretores/create')
            ->post('/painel/corretores', [])
            ->assertRedirect('/painel/corretores/create')
            ->assertSessionHasErrors(['name', 'email', 'password', 'phone', 'creci_number', 'creci_state', 'hired_at', 'commission_percent']);

        $this->actingAs($admin)
            ->from('/painel/corretores/create')
            ->post('/painel/corretores', $this->payload())
            ->assertRedirect('/painel/corretores/create')
            ->assertSessionHasErrors(['email', 'creci_number']);

        $this->actingAs($admin)
            ->post('/painel/corretores', $this->payload([
                'email' => 'outra@example.com',
                'creci_state' => 'MG',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('brokers', [
            'creci_number' => '12345',
            'creci_state' => 'MG',
        ]);
    }

    public function test_admin_cannot_assign_the_administrator_role_from_the_broker_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/painel/corretores/create')
            ->post('/painel/corretores', $this->payload(['role' => 'admin']))
            ->assertRedirect('/painel/corretores/create')
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'ana.corretora@example.com']);
    }

    public function test_editing_a_broker_keeps_the_activity_history(): void
    {
        $admin = User::factory()->admin()->create();
        $broker = Broker::factory()->create([
            'creci_number' => '12345',
            'creci_state' => 'SP',
            'phone' => '19999990000',
        ]);
        $visit = Visit::factory()->create([
            'user_id' => $broker->user_id,
            'notes' => 'Visita que precisa permanecer.',
        ]);

        $this->actingAs($admin)
            ->put(route('panel.brokers.update', $broker), $this->payload([
                'name' => 'Ana Atualizada',
                'email' => $broker->user->email,
                'phone' => '19888887777',
            ]))
            ->assertRedirect(route('panel.brokers.show', $broker));

        $visit->refresh();
        $broker->refresh()->load('user');

        $this->assertSame($broker->user_id, $visit->user_id);
        $this->assertSame('Visita que precisa permanecer.', $visit->notes);
        $this->assertSame('Ana Atualizada', $broker->user->name);
        $this->assertSame('19888887777', $broker->phone);
        $this->assertTrue(BrokerActivity::query()->where('broker_id', $broker->id)->where('action', 'updated')->exists());
    }

    public function test_deactivated_broker_cannot_sign_in_until_activated(): void
    {
        $admin = User::factory()->admin()->create();
        $broker = Broker::factory()->create();
        $email = $broker->user->email;

        $this->actingAs($admin)
            ->patch(route('panel.brokers.status', $broker), ['status' => 'inactive'])
            ->assertRedirect(route('panel.brokers.show', $broker));

        $this->assertNotNull($broker->user()->firstOrFail()->deactivated_at);

        $this->post('/logout');
        $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => 'password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)
            ->patch(route('panel.brokers.status', $broker), ['status' => 'active'])
            ->assertRedirect(route('panel.brokers.show', $broker));

        $this->post('/logout');
        $this->post('/login', [
            'email' => $email,
            'password' => 'password',
        ])->assertRedirect(route('panel.home'));
        $this->assertAuthenticated();
    }

    public function test_a_deactivated_session_is_closed_on_the_next_request(): void
    {
        $broker = Broker::factory()->create();
        $broker->user->forceFill(['deactivated_at' => now()])->save();

        $this->actingAs($broker->user)
            ->get('/painel')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_the_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        $broker = Broker::factory()->create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->patch(route('panel.brokers.status', $broker), ['status' => 'inactive'])
            ->assertForbidden();

        $this->assertNull($admin->fresh()->deactivated_at);
    }

    public function test_permissions_limit_each_role(): void
    {
        $broker = Broker::factory()->create(['commission_percent' => '6.00']);
        $other = Broker::factory()->create();
        $manager = User::factory()->create(['role' => UserRole::Manager, 'name' => 'Gerente Silva']);
        $team = Broker::factory()->create(['manager_user_id' => $manager->id, 'creci_number' => '77777']);

        $this->actingAs($broker->user)->get('/painel/corretores')->assertForbidden();
        $this->actingAs($broker->user)->get(route('panel.brokers.show', $other))->assertForbidden();
        $this->actingAs($broker->user)->post('/painel/corretores', $this->payload(['email' => 'novo@example.com']))->assertForbidden();

        $this->actingAs($broker->user)
            ->patch(route('panel.brokers.profile', $broker), [
                'phone' => '11911112222',
                'commission_percent' => '90',
                'role' => 'admin',
            ])
            ->assertRedirect(route('panel.brokers.show', $broker));

        $broker->refresh()->load('user');
        $this->assertSame('11911112222', $broker->phone);
        $this->assertSame('6.00', $broker->commission_percent);
        $this->assertSame(UserRole::Broker, $broker->user->role);

        $this->actingAs($manager)
            ->get('/painel/corretores')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brokers.total', 1)
                ->where('brokers.data.0.id', $team->id)
                ->where('canCreate', false));

        $this->actingAs($manager)->get(route('panel.brokers.show', $broker))->assertForbidden();
        $this->actingAs($manager)->get('/painel/corretores/create')->assertForbidden();
    }

    public function test_search_status_and_sort_filters_change_the_list(): void
    {
        $admin = User::factory()->admin()->create();
        $ana = Broker::factory()->create([
            'creci_number' => '100',
            'hired_at' => '2026-01-01',
        ]);
        $ana->user->update(['name' => 'Ana Lista']);
        $bruno = Broker::factory()->create([
            'creci_number' => '900',
            'hired_at' => '2026-06-01',
        ]);
        $bruno->user->update(['name' => 'Bruno Lista']);
        $bruno->user->forceFill(['deactivated_at' => now()])->save();

        $this->actingAs($admin)
            ->get('/painel/corretores?q=Ana')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('brokers.total', 1)->where('brokers.data.0.id', $ana->id));

        $this->actingAs($admin)
            ->get('/painel/corretores?q=900')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('brokers.total', 1)->where('brokers.data.0.id', $bruno->id));

        $this->actingAs($admin)
            ->get('/painel/corretores?status=inactive')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('brokers.total', 1)->where('brokers.data.0.id', $bruno->id));

        $this->actingAs($admin)
            ->get('/painel/corretores?sort=hired_at&direction=desc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('brokers.data.0.id', $bruno->id));
    }

    public function test_the_broker_list_is_paginated(): void
    {
        $admin = User::factory()->admin()->create();
        Broker::factory()->count(13)->create();

        $this->actingAs($admin)
            ->get('/painel/corretores')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brokers.total', 13)
                ->where('brokers.per_page', 12)
                ->has('brokers.data', 12));
    }

    public function test_profile_photo_is_stored_as_jpeg(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/painel/corretores', $this->payload([
                'photo' => UploadedFile::fake()->image('rosto.jpg', 80, 80),
            ]))
            ->assertRedirect();

        $broker = Broker::query()->firstOrFail();
        $this->assertNotNull($broker->photo_path);
        $this->assertStringEndsWith('.jpg', $broker->photo_path);
        Storage::disk('public')->assertExists($broker->photo_path);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Ana Corretores',
            'email' => 'ana.corretora@example.com',
            'password' => 'senha-segura',
            'password_confirmation' => 'senha-segura',
            'role' => 'corretor',
            'phone' => '19999990000',
            'creci_number' => '12345',
            'creci_state' => 'SP',
            'hired_at' => now()->toDateString(),
            'commission_percent' => '5,5',
            ...$overrides,
        ];
    }
}
