<?php

namespace App\Http\Requests\Panel;

use App\Enums\NegotiationStage;
use App\Models\Negotiation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class NegotiationStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $negotiation = $this->route('negotiation');

        return $negotiation instanceof Negotiation && ($this->user()?->can('update', $negotiation) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', new Enum(NegotiationStage::class)],
            'body' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stage.required' => 'Selecione a etapa.',
            'stage.Illuminate\Validation\Rules\Enum' => 'Selecione a etapa.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $negotiation = $this->route('negotiation');
                $stage = NegotiationStage::tryFrom((string) $this->input('stage'));

                if ($negotiation instanceof Negotiation && $stage !== null && $negotiation->stage === $stage) {
                    $validator->errors()->add('stage', 'Escolha outra etapa.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'stage' => trim((string) $this->input('stage')) ?: null,
            'body' => $this->filled('body') ? trim((string) $this->input('body')) : null,
        ]);
    }
}
