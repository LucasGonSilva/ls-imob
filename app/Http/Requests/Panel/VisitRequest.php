<?php

namespace App\Http\Requests\Panel;

use App\Enums\VisitStatus;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Visit;
use App\Rules\VisibleProperty;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class VisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $visit = $this->route('visit');

        if ($visit instanceof Visit) {
            return $this->user()?->can('update', $visit) ?? false;
        }

        return $this->user()?->can('create', Visit::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'person' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! preg_match('/^(client|lead):(\d+)$/', $value, $matches)) {
                    $fail('Selecione a pessoa.');

                    return;
                }

                $exists = $matches[1] === 'client'
                    ? Client::query()->whereKey($matches[2])->exists()
                    : Lead::query()->whereKey($matches[2])->exists();

                if (! $exists) {
                    $fail('Selecione uma pessoa cadastrada.');
                }
            }],
            'property_id' => ['required', 'integer', Rule::exists(Property::class, 'id')->whereNull('deleted_at'), new VisibleProperty($this->retainedPropertyId())],
            'scheduled_date' => ['required', 'date_format:Y-m-d'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'status' => ['required', new Enum(VisitStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'person.required' => 'Selecione a pessoa.',
            'property_id.required' => 'Selecione o imóvel.',
            'property_id.exists' => 'Selecione um imóvel cadastrado.',
            'scheduled_date.required' => 'Informe a data.',
            'scheduled_date.date_format' => 'Informe uma data válida.',
            'scheduled_time.required' => 'Informe o horário.',
            'scheduled_time.date_format' => 'Informe um horário válido.',
            'status.required' => 'Selecione a situação.',
            'status.Illuminate\Validation\Rules\Enum' => 'Selecione a situação.',
        ];
    }

    private function retainedPropertyId(): ?int
    {
        $visit = $this->route('visit');

        return $visit instanceof Visit ? $visit->property_id : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'person' => trim((string) $this->input('person')),
            'property_id' => $this->filled('property_id') ? $this->input('property_id') : null,
            'scheduled_date' => trim((string) $this->input('scheduled_date')),
            'scheduled_time' => trim((string) $this->input('scheduled_time')),
            'status' => trim((string) $this->input('status')) ?: null,
            'notes' => $this->filled('notes') ? trim((string) $this->input('notes')) : null,
        ]);
    }
}
