<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Panel\Concerns\ValidatesContact;
use App\Models\Lead;
use App\Models\Property;
use App\Rules\VisibleProperty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LeadRequest extends FormRequest
{
    use ValidatesContact;

    public function authorize(): bool
    {
        $lead = $this->route('lead');

        if ($lead instanceof Lead) {
            return $this->user()?->can('update', $lead) ?? false;
        }

        return $this->user()?->can('create', Lead::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->contactRules(),
            'property_ids' => ['nullable', 'array', 'max:30'],
            'property_ids.*' => [
                'integer',
                Rule::exists(Property::class, 'id')->whereNull('deleted_at'),
                new VisibleProperty,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->contactMessages(),
            'property_ids.max' => 'Selecione no máximo 30 imóveis.',
            'property_ids.*.exists' => 'Selecione um imóvel cadastrado.',
            'property_ids.*.integer' => 'Selecione um imóvel cadastrado.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->rejectInvertedPrices($validator);
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareContact();

        $ids = collect((array) $this->input('property_ids', []))
            ->filter(fn (mixed $id): bool => $id !== null && $id !== '')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $this->merge([
            'property_ids' => $ids,
        ]);
    }
}
