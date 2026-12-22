<?php

namespace App\Http\Requests\Panel;

use App\Models\Lead;
use App\Models\Negotiation;
use App\Models\Property;
use App\Rules\VisibleProperty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NegotiationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $negotiation = $this->route('negotiation');

        if ($negotiation instanceof Negotiation) {
            return $this->user()?->can('update', $negotiation) ?? false;
        }

        return $this->user()?->can('create', Negotiation::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lead_id' => ['required', 'integer', Rule::exists(Lead::class, 'id')->whereNull('deleted_at')],
            'property_id' => ['nullable', 'integer', Rule::exists(Property::class, 'id')->whereNull('deleted_at'), new VisibleProperty($this->retainedPropertyId())],
            'notes' => ['nullable', 'string', 'max:2000'],
            'history_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lead_id.required' => 'Selecione o interessado.',
            'lead_id.exists' => 'Selecione um interessado cadastrado.',
            'property_id.exists' => 'Selecione um imóvel cadastrado.',
        ];
    }

    private function retainedPropertyId(): ?int
    {
        $negotiation = $this->route('negotiation');

        return $negotiation instanceof Negotiation ? $negotiation->property_id : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lead_id' => $this->filled('lead_id') ? $this->input('lead_id') : null,
            'property_id' => $this->filled('property_id') ? $this->input('property_id') : null,
            'notes' => $this->filled('notes') ? trim((string) $this->input('notes')) : null,
            'history_note' => $this->filled('history_note') ? trim((string) $this->input('history_note')) : null,
        ]);
    }
}
