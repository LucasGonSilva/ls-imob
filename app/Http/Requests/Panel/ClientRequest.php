<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Panel\Concerns\ValidatesContact;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ClientRequest extends FormRequest
{
    use ValidatesContact;

    public function authorize(): bool
    {
        $client = $this->route('client');

        if ($client instanceof Client) {
            return $this->user()?->can('update', $client) ?? false;
        }

        return $this->user()?->can('create', Client::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->contactRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->contactMessages();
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
    }
}
