<?php

namespace App\Http\Requests\Panel;

use App\Models\Broker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrokerStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $broker = $this->route('broker');

        if (! $broker instanceof Broker) {
            return false;
        }

        $ability = $this->input('status') === 'inactive' ? 'deactivate' : 'activate';

        return $this->user()?->can($ability, $broker) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Informe a situação da conta.',
            'status.in' => 'Informe a situação da conta.',
        ];
    }
}
