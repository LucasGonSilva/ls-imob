<?php

namespace App\Support;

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
use Illuminate\Database\Eloquent\Model;

class OfficeReport
{
    /**
     * @return array{
     *     properties: int,
     *     available: int,
     *     sold: int,
     *     rented: int,
     *     leads: int,
     *     newContacts: int,
     *     scheduledVisits: int,
     *     openNegotiations: int
     * }
     */
    public function summary(): array
    {
        $availability = $this->counts(Property::class, 'availability');

        return [
            'properties' => array_sum($availability),
            'available' => $availability[PropertyAvailability::Available->value] ?? 0,
            'sold' => $availability[PropertyAvailability::Sold->value] ?? 0,
            'rented' => $availability[PropertyAvailability::Rented->value] ?? 0,
            'leads' => Lead::query()->count(),
            'newContacts' => Lead::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'scheduledVisits' => Visit::query()->where('status', VisitStatus::Scheduled)->count(),
            'openNegotiations' => Negotiation::query()
                ->whereNotIn('stage', [NegotiationStage::Closed->value, NegotiationStage::Lost->value])
                ->count(),
        ];
    }

    /**
     * @return list<array{id: int, code: string, title: string, city: string, availability: string, url: string}>
     */
    public function latestProperties(): array
    {
        return Property::portfolio()
            ->latest('id')
            ->limit(5)
            ->get(['id', 'code', 'title', 'city', 'availability'])
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'code' => $property->code,
                'title' => $property->title,
                'city' => $property->city,
                'availability' => $property->availability->label(),
                'url' => '/painel/imoveis/'.$property->id,
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, origin: string, at: string, url: string}>
     */
    public function latestLeads(): array
    {
        return Lead::query()
            ->latest('id')
            ->limit(5)
            ->get(['id', 'name', 'origin', 'created_at'])
            ->map(fn (Lead $lead): array => [
                'id' => $lead->id,
                'name' => $lead->name,
                'origin' => $lead->origin->label(),
                'at' => $lead->created_at?->timezone((string) config('app.timezone'))->format('d/m/Y'),
                'url' => '/painel/interessados/'.$lead->id,
            ])
            ->all();
    }

    /**
     * @return list<array{title: string, rows: list<array{label: string, count: int}>}>
     */
    public function groups(): array
    {
        return [
            $this->group('Imóveis por situação', Property::class, 'availability', PropertyAvailability::cases()),
            $this->group('Imóveis por finalidade', Property::class, 'purpose', PropertyPurpose::cases()),
            $this->group('Interessados por origem', Lead::class, 'origin', ContactOrigin::cases()),
            $this->group('Negociações por etapa', Negotiation::class, 'stage', NegotiationStage::cases()),
            $this->group('Visitas por situação', Visit::class, 'status', VisitStatus::cases()),
        ];
    }

    /**
     * @return list<array{id: int, when: string, person: string, property: string, url: string}>
     */
    public function upcomingVisits(): array
    {
        return Visit::query()
            ->where('status', VisitStatus::Scheduled)
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->limit(8)
            ->with(['client', 'lead', 'property'])
            ->get()
            ->map(function (Visit $visit): array {
                $property = $visit->property;
                $user = auth()->user();
                $visible = $property !== null && (! $user instanceof User || PropertyAccess::allows($user, $property));

                return [
                    'id' => $visit->id,
                    'when' => $visit->scheduled_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i'),
                    'person' => $visit->client?->name ?? $visit->lead?->name ?? 'Pessoa removida',
                    'property' => $property === null
                        ? 'Imóvel removido'
                        : ($visible ? $property->code.' · '.$property->title : 'Imóvel de outra carteira'),
                    'url' => '/painel/visitas/'.$visit->id,
                ];
            })
            ->all();
    }

    /**
     * @param  class-string<Model>  $model
     * @param  list<PropertyAvailability|PropertyPurpose|ContactOrigin|NegotiationStage|VisitStatus>  $cases
     * @return array{title: string, rows: list<array{label: string, count: int}>}
     */
    private function group(string $title, string $model, string $column, array $cases): array
    {
        $counts = $this->counts($model, $column);

        return [
            'title' => $title,
            'rows' => array_map(fn (PropertyAvailability|PropertyPurpose|ContactOrigin|NegotiationStage|VisitStatus $case): array => [
                'label' => $case->label(),
                'count' => $counts[$case->value] ?? 0,
            ], $cases),
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @return array<string, int>
     */
    private function counts(string $model, string $column): array
    {
        $query = $model === Property::class ? Property::portfolio() : $model::query();

        return $query
            ->selectRaw($column.' as bucket, count(*) as total')
            ->groupBy($column)
            ->pluck('total', 'bucket')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }
}
