<?php

namespace App\Services;

use App\Enums\ContactOrigin;
use App\Models\Client;
use App\Models\ContactHistory;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Number;

class RecordContactHistory
{
    public function write(Client|Lead $subject, string $body, ?User $user): ContactHistory
    {
        return $subject->histories()->create([
            'user_id' => $user?->id,
            'body' => trim($body),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>|null  $propertyIds
     * @return list<string>
     */
    public function changes(Client|Lead $subject, array $data, ?array $propertyIds = null): array
    {
        $lines = [];

        if ($subject->name !== $data['name']
            || $subject->phone !== $data['phone']
            || ($subject->whatsapp ?? '') !== (string) ($data['whatsapp'] ?? '')
            || ($subject->email ?? '') !== (string) ($data['email'] ?? '')) {
            $lines[] = 'Dados de contato atualizados.';
        }

        $origin = $data['origin'] instanceof ContactOrigin
            ? $data['origin']
            : ContactOrigin::from((string) $data['origin']);

        if ($subject->origin !== $origin) {
            $lines[] = 'Origem alterada para '.$origin->label().'.';
        }

        if ($this->moneyChanged($subject->price_min, $data['price_min'] ?? null)
            || $this->moneyChanged($subject->price_max, $data['price_max'] ?? null)) {
            $lines[] = 'Faixa de preço alterada para '.$this->rangeLabel($data['price_min'] ?? null, $data['price_max'] ?? null).'.';
        }

        if ($propertyIds !== null && $subject instanceof Lead) {
            $current = $subject->properties->pluck('id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();
            $next = collect($propertyIds)->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();

            if ($current !== $next) {
                $lines[] = 'Imóveis de interesse atualizados.';
            }
        }

        return $lines;
    }

    private function moneyChanged(mixed $current, mixed $next): bool
    {
        $currentEmpty = $current === null || $current === '';
        $nextEmpty = $next === null || $next === '';

        if ($currentEmpty && $nextEmpty) {
            return false;
        }

        if ($currentEmpty || $nextEmpty) {
            return true;
        }

        return abs((float) $current - (float) $next) >= 0.01;
    }

    private function rangeLabel(mixed $minimum, mixed $maximum): string
    {
        if (($minimum === null || $minimum === '') && ($maximum === null || $maximum === '')) {
            return 'sem faixa informada';
        }

        $parts = [];

        if ($minimum !== null && $minimum !== '') {
            $parts[] = 'a partir de '.Number::currency((float) $minimum, in: 'BRL', locale: 'pt_BR');
        }

        if ($maximum !== null && $maximum !== '') {
            $parts[] = 'até '.Number::currency((float) $maximum, in: 'BRL', locale: 'pt_BR');
        }

        return implode(' ', $parts);
    }
}
