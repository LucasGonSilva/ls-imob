<?php

namespace App\Rules;

use App\Models\Property;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class VisibleProperty implements ValidationRule
{
    public function __construct(private ?int $retainedId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if ($this->retainedId !== null && (int) $value === $this->retainedId) {
            return;
        }

        $user = auth()->user();

        if (! $user instanceof User || ! Property::query()->visibleTo($user)->whereKey($value)->exists()) {
            $fail('Selecione um imóvel da sua carteira.');
        }
    }
}
