<?php

namespace App\Support;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Broker;
use App\Models\BrokerActivity;
use App\Models\NegotiationHistory;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Number;

class BrokerPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function summary(Broker $broker): array
    {
        $user = $broker->user;

        return [
            'id' => $broker->id,
            'name' => $user?->name,
            'email' => $user?->email,
            'phone' => $broker->phone,
            'creci' => $broker->creci_number.'/'.$broker->creci_state,
            'hiredAt' => $broker->hired_at?->format('d/m/Y'),
            'status' => $user?->isActive() ? 'Ativo' : 'Desativado',
            'active' => $user?->isActive() ?? false,
            'photoUrl' => $broker->photoUrl(),
            'url' => '/painel/corretores/'.$broker->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function form(Broker $broker): array
    {
        $user = $broker->user;

        return [
            'id' => $broker->id,
            'name' => $user?->name,
            'email' => $user?->email,
            'role' => $user?->role->value,
            'cpf' => $this->formatCpf($broker->cpf),
            'birth_date' => $broker->birth_date?->format('Y-m-d') ?? '',
            'phone' => $broker->phone,
            'whatsapp' => $broker->whatsapp ?? '',
            'address' => $broker->address ?? '',
            'photoUrl' => $broker->photoUrl(),
            'creci_number' => $broker->creci_number,
            'creci_state' => $broker->creci_state,
            'hired_at' => $broker->hired_at?->format('Y-m-d') ?? '',
            'employment_type' => $broker->employment_type?->value ?? '',
            'commission_percent' => $this->decimal($broker->commission_percent),
            'notes' => $broker->notes ?? '',
            'manager_user_id' => $broker->manager_user_id ? (string) $broker->manager_user_id : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function page(Broker $broker): array
    {
        $user = $broker->user;
        $summary = $this->summary($broker);

        return [
            ...$summary,
            'role' => $user?->role->label(),
            'cpf' => $this->formatCpf($broker->cpf),
            'birthDate' => $broker->birth_date?->format('d/m/Y'),
            'whatsapp' => $broker->whatsapp,
            'address' => $broker->address,
            'creciNumber' => $broker->creci_number,
            'creciState' => $broker->creci_state,
            'employment' => $broker->employment_type?->label(),
            'commission' => Number::percentage((float) $broker->commission_percent, 2, locale: 'pt_BR'),
            'notes' => $broker->notes,
            'manager' => $broker->manager?->name,
            'registeredAt' => $broker->created_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i'),
            'visitsRecorded' => $user === null ? 0 : Visit::query()->where('user_id', $user->id)->count(),
            'stageChanges' => $user === null ? 0 : NegotiationHistory::query()->where('user_id', $user->id)->count(),
            'activities' => $broker->activities->map(fn (BrokerActivity $activity): array => [
                'body' => $activity->body,
                'at' => $activity->created_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i'),
                'author' => $activity->user?->name,
            ])->values(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function roles(): array
    {
        return collect(UserRole::cases())
            ->filter(fn (UserRole $role): bool => $role->assignableInBrokerForm())
            ->map(fn (UserRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function employmentTypes(): array
    {
        return collect(EmploymentType::cases())
            ->map(fn (EmploymentType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public function managers(?int $exceptUserId = null): array
    {
        return User::query()
            ->where('role', UserRole::Manager)
            ->whereNull('deactivated_at')
            ->when($exceptUserId !== null, fn ($query) => $query->whereKeyNot($exceptUserId))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'value' => $user->id,
                'label' => $user->name,
            ])
            ->all();
    }

    private function formatCpf(?string $cpf): string
    {
        if ($cpf === null || strlen($cpf) !== 11) {
            return $cpf ?? '';
        }

        return substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2);
    }

    private function decimal(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return number_format((float) $value, 2, ',', '.');
    }
}
