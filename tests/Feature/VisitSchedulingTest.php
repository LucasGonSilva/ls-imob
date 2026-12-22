<?php

namespace Tests\Feature;

use App\Enums\VisitStatus;
use App\Models\Client;
use App\Models\Property;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VisitSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_manage_visits(): void
    {
        $visit = Visit::factory()->create();

        $this->get('/painel/visitas')->assertRedirect(route('login'));
        $this->post('/painel/visitas', [])->assertRedirect(route('login'));
        $this->get(route('panel.visits.show', $visit))->assertRedirect(route('login'));
    }

    public function test_admin_and_broker_can_manage_visits(): void
    {
        $visit = Visit::factory()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->create()] as $user) {
            $this->assertTrue($user->can('viewAny', Visit::class));
            $this->assertTrue($user->can('view', $visit));
            $this->assertTrue($user->can('create', Visit::class));
            $this->assertTrue($user->can('update', $visit));
            $this->assertTrue($user->can('delete', $visit));
        }
    }

    public function test_a_broker_schedules_a_visit_for_a_client_and_a_property(): void
    {
        $broker = User::factory()->create();
        $client = Client::factory()->create();
        $property = Property::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/visitas', [
                'person' => 'client:'.$client->id,
                'property_id' => $property->id,
                'scheduled_date' => '2026-12-20',
                'scheduled_time' => '15:00',
                'status' => 'agendada',
                'notes' => 'Levar a planta.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Visita agendada.');

        $visit = Visit::query()->firstOrFail();

        $this->assertSame($client->id, $visit->client_id);
        $this->assertNull($visit->lead_id);
        $this->assertSame($property->id, $visit->property_id);
        $this->assertSame($broker->id, $visit->user_id);
        $this->assertSame(VisitStatus::Scheduled, $visit->status);
        $this->assertSame('2026-12-20 15:00:00', $visit->scheduled_at?->format('Y-m-d H:i:s'));
        $this->assertSame('Levar a planta.', $visit->notes);
    }

    public function test_an_empty_visit_explains_what_is_missing(): void
    {
        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/visitas', [])
            ->assertSessionHasErrors([
                'person' => 'Selecione a pessoa.',
                'property_id' => 'Selecione o imóvel.',
                'scheduled_date' => 'Informe a data.',
                'scheduled_time' => 'Informe o horário.',
            ]);
    }

    public function test_a_removed_property_cannot_be_scheduled(): void
    {
        $broker = User::factory()->create();
        $client = Client::factory()->create();
        $property = Property::factory()->create();
        $property->delete();

        $this->actingAs($broker)
            ->post('/painel/visitas', [
                'person' => 'client:'.$client->id,
                'property_id' => $property->id,
                'scheduled_date' => '2026-12-20',
                'scheduled_time' => '15:00',
                'status' => 'agendada',
            ])
            ->assertSessionHasErrors(['property_id' => 'Selecione um imóvel cadastrado.']);

        $this->assertSame(0, Visit::query()->count());
    }

    public function test_the_agenda_splits_upcoming_and_past_visits(): void
    {
        $broker = User::factory()->create();
        Visit::factory()->create([
            'notes' => 'Visita de amanhã',
            'scheduled_at' => now()->addDay(),
            'status' => VisitStatus::Cancelled,
        ]);
        Visit::factory()->create([
            'notes' => 'Visita de ontem',
            'scheduled_at' => now()->subDay(),
            'status' => VisitStatus::Scheduled,
        ]);

        $this->actingAs($broker)
            ->get('/painel/visitas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Visits/Index')
                ->where('filters.when', 'futuras')
                ->has('visits.data', 1)
                ->where('visits.data.0.notes', 'Visita de amanhã')
                ->where('visits.data.0.statusLabel', 'Cancelada'));

        $this->actingAs($broker)
            ->get('/painel/visitas?when=anteriores')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Visits/Index')
                ->where('filters.when', 'anteriores')
                ->has('visits.data', 1)
                ->where('visits.data.0.notes', 'Visita de ontem')
                ->where('visits.data.0.statusLabel', 'Agendada'));
    }

    public function test_a_broker_updates_the_visit_status(): void
    {
        $broker = User::factory()->create();
        $visit = Visit::factory()->create(['status' => VisitStatus::Scheduled]);

        $this->actingAs($broker)
            ->from(route('panel.visits.show', $visit))
            ->patch(route('panel.visits.status', $visit), ['status' => 'realizada'])
            ->assertRedirect(route('panel.visits.show', $visit))
            ->assertSessionHas('success', 'Situação atualizada.');

        $this->assertSame(VisitStatus::Completed, $visit->refresh()->status);
    }

    public function test_a_deleted_visit_leaves_the_agenda_and_the_public_site(): void
    {
        $broker = User::factory()->create();
        $visit = Visit::factory()->create(['notes' => 'Nota secreta da visita']);

        $this->actingAs($broker)
            ->delete(route('panel.visits.destroy', $visit))
            ->assertRedirect(route('panel.visits.index'))
            ->assertSessionHas('success', 'Visita excluída.');

        $this->assertSoftDeleted($visit);

        $this->actingAs($broker)
            ->get(route('panel.visits.show', $visit))
            ->assertNotFound();

        $this->actingAs($broker)
            ->get('/painel/visitas?when=todas')
            ->assertDontSee('Nota secreta da visita');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Nota secreta da visita');

        $this->get('/imoveis')
            ->assertOk()
            ->assertDontSee('Nota secreta da visita');
    }
}
