<?php

namespace App\Http\Requests\Public;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InterestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
            'property_id' => [
                'nullable',
                'integer',
                Rule::exists(Property::class, 'id')->where('is_published', true)->whereNull('deleted_at'),
            ],
            'hp_field' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe seu nome.',
            'phone.required' => 'Informe um telefone.',
            'phone.regex' => 'Informe um telefone válido.',
            'email.email' => 'Informe um e-mail válido.',
            'property_id.exists' => 'Esse imóvel não está publicado.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            'phone' => Str::squish((string) $this->input('phone')),
            'email' => $this->filled('email') ? Str::squish((string) $this->input('email')) : null,
            'message' => $this->filled('message') ? trim((string) $this->input('message')) : null,
            'property_id' => $this->filled('property_id') ? $this->input('property_id') : null,
        ]);
    }
}
