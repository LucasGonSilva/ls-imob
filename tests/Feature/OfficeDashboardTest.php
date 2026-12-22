<?php

namespace Tests\Feature;

use App\Enums\ContactOrigin;
use App\Enums\NegotiationStage;
use App\Enums\PropertyAvailability;
use App\Enums\PropertyPurpose;
use App\Enums\VisitStatus;
use App\Models\Lead;
use App\Models\Negotiation;
use App\Models\Property;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OfficeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_the_dashboard_or_the_reports(): void
    {
        $this->get('/painel')->assertRedirect(route('login'));
        $this->get('/painel/relatorios')->assertRedirect(route('login'));
    }

    public function test_the_dashboard_counts_only_records_still_in_the_office(): void
    {
        $broker = User::factory()->create();

        $property = Property::factory()->create(['availability' => PropertyAvailability::Available]);
        Property::factory()->create(['availability' => PropertyAvailability::Sold]);
        Property::factory()->create(['availability' => PropertyAvailability::Rented]);
        Property::factory()->create(['availability' => PropertyAvailability::Available])->delete();

        $recent = Lead::factory()->create([
            'name' => 'Contato recente',
            'created_at' => now()->subDay(),
        ]);
        Lead::factory()->create([
            'name' => 'Contato antigo',
            'created_at' => now()->subDays(8),
        ]);
        Lead::factory()->create(['name' => 'Interessado removido'])->delete();

        Visit::factory()->create([
            'property_id' => $property->id,
            'status' => VisitStatus::Scheduled,
        ]);
        Visit::factory()->create([
            'property_id' => $property->id,
            'status' => VisitStatus::Completed,
        ]);
        Visit::factory()->create([
            'property_id' => $property->id,
            'status' => VisitStatus::Scheduled,
        ])->delete();

        Negotiation::factory()->create([
            'lead_id' => $recent->id,
            'stage' => NegotiationStage::InService,
        ]);
        Negotiation::factory()->create([
            'lead_id' => $recent->id,
            'stage' => NegotiationStage::Closed,
        ]);
        Negotiation::factory()->create([
            'lead_id' => $recent->id,
            'stage' => NegotiationStage::Lost,
        ]);
        Negotiation::factory()->create([
            'lead_id' => $recent->id,
            'stage' => NegotiationStage::New,
        ])->delete();

        $this->actingAs($broker)
            ->get('/painel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Home')
                ->where('summary.properties', 3)
                ->where('summary.available', 1)
                ->where('summary.sold', 1)
                ->where('summary.rented', 1)
                ->where('summary.leads', 2)
                ->where('summary.newContacts', 1)
                ->where('summary.scheduledVisits', 1)
                ->where('summary.openNegotiations', 1)
                ->where('latestLeads.0.name', 'Contato antigo')
                ->where('latestLeads.1.name', 'Contato recente')
                ->has('latestProperties', 3));
    }

    public function test_reports_group_the_same_records_and_stay_off_the_public_site(): void
    {
        $broker = User::factory()->create();
        $property = Property::factory()->create([
            'purpose' => PropertyPurpose::Rent,
            'availability' => PropertyAvailability::Available,
            'code' => 'CS-90',
            'title' => 'Casa do relatório',
        ]);
        $lead = Lead::factory()->create([
            'name' => 'Interessado que não aparece no site',
            'origin' => ContactOrigin::WhatsApp,
        ]);
        Visit::factory()->create([
            'lead_id' => $lead->id,
            'client_id' => null,
            'property_id' => $property->id,
            'status' => VisitStatus::Scheduled,
            'scheduled_at' => now()->addDays(2),
            'notes' => 'Visita que fica só no painel',
        ]);
        Negotiation::factory()->create([
            'lead_id' => $lead->id,
            'stage' => NegotiationStage::Negotiating,
        ]);

        $this->actingAs($broker)
            ->get('/painel/relatorios')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Reports/Index')
                ->where('groups.0.rows', fn ($rows) => collect($rows)->firstWhere('label', 'Disponível')['count'] === 1)
                ->where('groups.1.rows', fn ($rows) => collect($rows)->firstWhere('label', 'Aluguel')['count'] === 1)
                ->where('groups.2.rows', fn ($rows) => collect($rows)->firstWhere('label', 'WhatsApp')['count'] === 1)
                ->where('groups.3.rows', fn ($rows) => collect($rows)->firstWhere('label', 'Em negociação')['count'] === 1)
                ->where('groups.4.rows', fn ($rows) => collect($rows)->firstWhere('label', 'Agendada')['count'] === 1)
                ->where('upcomingVisits.0.person', 'Interessado que não aparece no site')
                ->where('upcomingVisits.0.property', 'CS-90 · Casa do relatório'));

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Interessado que não aparece no site')
            ->assertDontSee('Visita que fica só no painel');

        $this->get('/imoveis')
            ->assertOk()
            ->assertDontSee('Interessado que não aparece no site');
    }
}
