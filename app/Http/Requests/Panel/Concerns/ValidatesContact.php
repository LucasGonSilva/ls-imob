<?php

namespace App\Http\Requests\Panel\Concerns;

use App\Enums\ContactOrigin;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

trait ValidatesContact
{
    /**
     * @return array<string, mixed>
     */
    protected function contactRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'whatsapp' => ['nullable', 'string', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'origin' => ['required', new Enum(ContactOrigin::class)],
            'price_min' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function contactMessages(): array
    {
        return [
            'name.required' => 'Informe o nome.',
            'phone.required' => 'Informe um telefone.',
            'phone.regex' => 'Informe um telefone válido.',
            'whatsapp.regex' => 'Informe um WhatsApp válido.',
            'email.email' => 'Informe um e-mail válido.',
            'origin.required' => 'Selecione a origem.',
            'origin.Illuminate\Validation\Rules\Enum' => 'Selecione a origem.',
            'price_min.numeric' => 'Informe um valor mínimo válido.',
            'price_max.numeric' => 'Informe um valor máximo válido.',
        ];
    }

    protected function rejectInvertedPrices(Validator $validator): void
    {
        $minimum = $this->input('price_min');
        $maximum = $this->input('price_max');

        if ($minimum !== null && $minimum !== '' && $maximum !== null && $maximum !== '' && (float) $minimum > (float) $maximum) {
            $validator->errors()->add('price_min', 'O valor mínimo não pode ser maior que o máximo.');
        }
    }

    protected function prepareContact(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            'phone' => Str::squish((string) $this->input('phone')),
            'whatsapp' => $this->blankToNull('whatsapp'),
            'email' => $this->blankToNull('email'),
            'origin' => $this->blankToNull('origin'),
            'price_min' => $this->decimal($this->input('price_min')),
            'price_max' => $this->decimal($this->input('price_max')),
            'notes' => $this->filled('notes') ? trim((string) $this->input('notes')) : null,
        ]);
    }

    private function blankToNull(string $key): ?string
    {
        $value = Str::squish((string) $this->input($key));

        return $value === '' ? null : $value;
    }

    private function decimal(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value === '' ? null : $value;
        }

        $value = trim(str_replace(',', '.', $value));

        return $value === '' ? null : $value;
    }
}
