<?php

namespace App\Support;

use App\Enums\ContactOrigin;
use App\Models\Client;
use App\Models\ContactHistory;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Number;

class ContactPresenter
{
    public function __construct(private WhatsAppLink $whatsapp) {}

    /**
     * @return list<array{value: string, label: string}>
     */
    public function origins(): array
    {
        return collect(ContactOrigin::cases())
            ->map(fn (ContactOrigin $origin): array => [
                'value' => $origin->value,
                'label' => $origin->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, code: string, title: string, city: string}>
     */
    public function propertyOptions(): array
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
     * @return array<string, mixed>
     */
    public function summary(Client|Lead $person): array
    {
        return [
            'id' => $person->id,
            'name' => $person->name,
            'phone' => $person->phone,
            'origin' => $person->origin->label(),
            'priceLabel' => $this->rangeLabel($person->price_min, $person->price_max),
            'propertyCount' => $person instanceof Lead ? (int) ($person->properties_count ?? 0) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function form(Client|Lead $person): array
    {
        return [
            'id' => $person->id,
            'name' => $person->name,
            'phone' => $person->phone,
            'whatsapp' => $person->whatsapp ?? '',
            'email' => $person->email ?? '',
            'origin' => $person->origin->value,
            'price_min' => $this->moneyInput($person->price_min),
            'price_max' => $this->moneyInput($person->price_max),
            'notes' => $person->notes ?? '',
            'message' => $person instanceof Lead ? $person->message : null,
            'property_ids' => $person instanceof Lead
                ? $person->properties
                    ->filter(fn (Property $property): bool => $this->canSee($property))
                    ->pluck('id')
                    ->map(fn (mixed $id): int => (int) $id)
                    ->values()
                    ->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function page(Client|Lead $person): array
    {
        $inquiry = $person instanceof Lead ? $person->property : null;

        return [
            ...$this->form($person),
            'originLabel' => $person->origin->label(),
            'priceLabel' => $this->rangeLabel($person->price_min, $person->price_max),
            'whatsappUrl' => $this->whatsapp->direct($person->whatsapp),
            'inquiry' => $inquiry === null ? null : $this->propertyCard($inquiry),
            'properties' => $person instanceof Lead
                ? $person->properties->map(fn (Property $property): array => $this->propertyCard($property))->values()->all()
                : [],
            'histories' => $person->histories->map(fn (ContactHistory $history): array => [
                'id' => $history->id,
                'body' => $history->body,
                'author' => $history->user?->name ?? 'Site',
                'at' => $history->created_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i'),
            ])->values()->all(),
        ];
    }

    /**
     * @return array{id: int|null, code: string|null, title: string, city: string|null, available: bool, visible: bool}
     */
    private function propertyCard(Property $property): array
    {
        if (! $this->canSee($property)) {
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

    private function canSee(Property $property): bool
    {
        $user = auth()->user();

        return ! $user instanceof User || PropertyAccess::allows($user, $property);
    }

    private function rangeLabel(mixed $minimum, mixed $maximum): string
    {
        if ($minimum === null && $maximum === null) {
            return 'Sem faixa informada';
        }

        $parts = [];

        if ($minimum !== null) {
            $parts[] = 'A partir de '.Number::currency((float) $minimum, in: 'BRL', locale: 'pt_BR');
        }

        if ($maximum !== null) {
            $parts[] = 'Até '.Number::currency((float) $maximum, in: 'BRL', locale: 'pt_BR');
        }

        return implode(' · ', $parts);
    }

    private function moneyInput(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return str_replace('.', ',', number_format((float) $value, 2, '.', ''));
    }
}
