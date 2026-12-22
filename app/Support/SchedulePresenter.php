<?php

namespace App\Support;

use App\Enums\NegotiationStage;
use App\Enums\VisitStatus;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Negotiation;
use App\Models\NegotiationHistory;
use App\Models\Property;
use App\Models\User;
use App\Models\Visit;

class SchedulePresenter
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public function people(): array
    {
        $clients = Client::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Client $client): array => [
                'value' => 'client:'.$client->id,
                'label' => 'Cliente · '.$client->name,
            ]);

        $leads = Lead::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Lead $lead): array => [
                'value' => 'lead:'.$lead->id,
                'label' => 'Interessado · '.$lead->name,
            ]);

        return $clients->concat($leads)->values()->all();
    }

    /**
     * @return list<array{id: int, code: string, title: string, city: string}>
     */
    public function properties(): array
    {
        return Property::portfolio()
            ->orderBy('code')
            ->get(['id', 'code', 'title', 'city'])
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'code' => $property->code,
                'title' => $property->title,
                'city' => $property->city,
            ])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function statuses(): array
    {
        return collect(VisitStatus::cases())
            ->map(fn (VisitStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function stages(): array
    {
        return collect(NegotiationStage::cases())
            ->map(fn (NegotiationStage $stage): array => [
                'value' => $stage->value,
                'label' => $stage->label(),
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function leads(): array
    {
        return Lead::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Lead $lead): array => [
                'id' => $lead->id,
                'name' => $lead->name,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function visitSummary(Visit $visit): array
    {
        $property = $visit->property;

        return [
            'id' => $visit->id,
            'when' => $visit->scheduled_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i'),
            'date' => $visit->scheduled_at?->timezone((string) config('app.timezone'))->format('Y-m-d'),
            'time' => $visit->scheduled_at?->timezone((string) config('app.timezone'))->format('H:i'),
            'status' => $visit->status->value,
            'statusLabel' => $visit->status->label(),
            'notes' => $visit->notes,
            'person' => $visit->client_id !== null ? 'client:'.$visit->client_id : 'lead:'.$visit->lead_id,
            'personName' => $visit->client?->name ?? $visit->lead?->name ?? 'Pessoa removida',
            'personUrl' => $this->personUrl($visit),
            'property' => $this->propertyCard($property),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function negotiationSummary(Negotiation $negotiation): array
    {
        $property = $negotiation->property;
        $card = $this->propertyCard($property);

        return [
            'id' => $negotiation->id,
            'stage' => $negotiation->stage->value,
            'stageLabel' => $negotiation->stage->label(),
            'notes' => $negotiation->notes,
            'leadId' => $negotiation->lead_id,
            'leadName' => $negotiation->lead?->name ?? 'Interessado removido',
            'leadUrl' => $negotiation->lead !== null && $negotiation->lead->deleted_at === null
                ? '/painel/interessados/'.$negotiation->lead_id
                : null,
            'propertyId' => $card !== null && $card['visible'] ? $negotiation->property_id : null,
            'property' => $card,
            'updatedAt' => $negotiation->updated_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function negotiationPage(Negotiation $negotiation): array
    {
        return [
            ...$this->negotiationSummary($negotiation),
            'histories' => $negotiation->histories->map(fn (NegotiationHistory $history): array => [
                'id' => $history->id,
                'from' => $history->from_stage?->label(),
                'to' => $history->to_stage->label(),
                'body' => $history->body,
                'author' => $history->user?->name ?? 'Site',
                'at' => $history->created_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i'),
            ])->values()->all(),
        ];
    }

    /**
     * @return array{visits: list<array<string, mixed>>, negotiations: list<array<string, mixed>>}
     */
    public function agenda(Client|Lead $person): array
    {
        $visits = $person->visits()
            ->with(['client', 'lead', 'property'])
            ->limit(8)
            ->get()
            ->map(fn (Visit $visit): array => $this->visitSummary($visit))
            ->all();

        $negotiations = $person instanceof Lead
            ? $person->negotiations()
                ->with(['lead', 'property'])
                ->limit(8)
                ->get()
                ->map(fn (Negotiation $negotiation): array => $this->negotiationSummary($negotiation))
                ->all()
            : [];

        return [
            'visits' => $visits,
            'negotiations' => $negotiations,
        ];
    }

    /**
     * @return array{id: int|null, code: string|null, title: string, city: string|null, available: bool, visible: bool}|null
     */
    private function propertyCard(?Property $property): ?array
    {
        if ($property === null) {
            return null;
        }

        $user = auth()->user();

        if ($user instanceof User && ! PropertyAccess::allows($user, $property)) {
            return [
                'id' => null,
                'code' => null,
                'title' => 'Imóvel de outra carteira',
                'city' => null,
                'available' => false,
                'visible' => false,
            ];
        }

        return [
            'id' => $property->id,
            'code' => $property->code,
            'title' => $property->title,
            'city' => $property->city,
            'available' => $property->deleted_at === null,
            'visible' => true,
        ];
    }

    private function personUrl(Visit $visit): ?string
    {
        if ($visit->client_id !== null && $visit->client !== null && $visit->client->deleted_at === null) {
            return '/painel/clientes/'.$visit->client_id;
        }

        if ($visit->lead_id !== null && $visit->lead !== null && $visit->lead->deleted_at === null) {
            return '/painel/interessados/'.$visit->lead_id;
        }

        return null;
    }
}
