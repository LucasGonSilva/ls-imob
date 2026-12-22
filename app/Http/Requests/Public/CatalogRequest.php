<?php

namespace App\Http\Requests\Public;

use App\Enums\PropertyCategory;
use App\Enums\PropertyPurpose;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CatalogRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', Rule::enum(PropertyCategory::class)],
            'purpose' => ['nullable', Rule::enum(PropertyPurpose::class)],
            'city' => ['nullable', 'string', 'max:80'],
            'price_min' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $minimum = $this->input('price_min');
                $maximum = $this->input('price_max');

                if ($minimum !== null && $maximum !== null && (float) $minimum > (float) $maximum) {
                    $validator->errors()->add('price_min', 'O valor mínimo não pode ser maior que o máximo.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.enum' => 'Selecione uma categoria válida.',
            'purpose.enum' => 'Selecione uma finalidade válida.',
            'price_min.numeric' => 'Informe um valor mínimo válido.',
            'price_max.numeric' => 'Informe um valor máximo válido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'q' => Str::squish((string) $this->input('q')),
            'category' => $this->blankToNull('category'),
            'purpose' => $this->blankToNull('purpose'),
            'city' => $this->blankToNull('city'),
            'price_min' => $this->decimal('price_min'),
            'price_max' => $this->decimal('price_max'),
        ]);
    }

    private function blankToNull(string $key): ?string
    {
        $value = Str::squish((string) $this->input($key));

        return $value === '' ? null : $value;
    }

    private function decimal(string $key): mixed
    {
        $value = $this->input($key);

        if (! is_string($value)) {
            return $value === '' ? null : $value;
        }

        $value = trim(str_replace(',', '.', $value));

        return $value === '' ? null : $value;
    }
}
