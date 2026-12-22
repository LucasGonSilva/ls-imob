<?php

namespace App\Http\Requests\Panel;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Broker;
use App\Models\User;
use App\Services\BrokerPhotoStorage;
use App\Support\BrazilianStates;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class BrokerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $broker = $this->route('broker');

        if ($broker instanceof Broker) {
            return $this->user()?->can('update', $broker) ?? false;
        }

        return $this->user()?->can('create', Broker::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $broker = $this->route('broker');
        $userId = $broker instanceof Broker ? $broker->user_id : null;

        return [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:160', Rule::unique(User::class, 'email')->ignore($userId)],
            'password' => [$broker instanceof Broker ? 'nullable' : 'required', 'string', 'min:8', 'max:255', 'confirmed'],
            'role' => ['required', Rule::in([UserRole::Manager->value, UserRole::Broker->value])],
            'cpf' => ['nullable', 'string', 'size:11', $this->cpfRule(), Rule::unique(Broker::class, 'cpf')->ignore($broker instanceof Broker ? $broker->id : null)],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'phone' => ['required', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:180'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:'.BrokerPhotoStorage::MAX_KILOBYTES, 'dimensions:max_width='.BrokerPhotoStorage::MAX_EDGE.',max_height='.BrokerPhotoStorage::MAX_EDGE],
            'remove_photo' => ['boolean'],
            'creci_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9A-Z.\-\/]+$/',
                Rule::unique(Broker::class, 'creci_number')->where('creci_state', (string) $this->input('creci_state'))->ignore($broker instanceof Broker ? $broker->id : null),
            ],
            'creci_state' => ['required', Rule::in(array_keys(BrazilianStates::names()))],
            'hired_at' => ['required', 'date', 'before_or_equal:today'],
            'employment_type' => ['nullable', new Enum(EmploymentType::class)],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'manager_user_id' => [
                'nullable',
                'integer',
                Rule::exists(User::class, 'id')->where(fn ($query) => $query
                    ->where('role', UserRole::Manager->value)
                    ->whereNull('deactivated_at')
                    ->whereNull('deleted_at')),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $broker = $this->route('broker');
                $managerId = $this->input('manager_user_id');

                if ($broker instanceof Broker && $managerId !== null && (int) $managerId === $broker->user_id) {
                    $validator->errors()->add('manager_user_id', 'O corretor não pode ser gerente de si mesmo.');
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
            'name.required' => 'Informe o nome completo.',
            'email.required' => 'Informe o e-mail de acesso.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está em uso.',
            'password.required' => 'Informe a senha inicial.',
            'password.min' => 'A senha precisa ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
            'role.required' => 'Selecione o perfil.',
            'role.in' => 'Selecione o perfil de corretor ou gerente.',
            'cpf.size' => 'Informe um CPF válido.',
            'cpf.unique' => 'Este CPF já está cadastrado.',
            'birth_date.date' => 'Informe uma data de nascimento válida.',
            'birth_date.before' => 'A data de nascimento precisa ser anterior a hoje.',
            'phone.required' => 'Informe o telefone.',
            'photo.image' => 'Envie uma imagem JPG, PNG ou WebP.',
            'photo.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'photo.extensions' => 'Envie uma imagem JPG, PNG ou WebP.',
            'photo.max' => 'A fotografia pode ter no máximo 5 MB.',
            'photo.dimensions' => 'A fotografia pode ter no máximo 4.500 pixels de largura ou altura.',
            'creci_number.required' => 'Informe o número do CRECI.',
            'creci_number.regex' => 'Use letras, números, ponto, hífen ou barra no CRECI.',
            'creci_number.unique' => 'Este CRECI já está cadastrado neste estado.',
            'creci_state.required' => 'Selecione o estado do CRECI.',
            'creci_state.in' => 'Selecione o estado do CRECI.',
            'hired_at.required' => 'Informe a data de admissão.',
            'hired_at.date' => 'Informe uma data de admissão válida.',
            'hired_at.before_or_equal' => 'A admissão não pode ser futura.',
            'employment_type.Illuminate\Validation\Rules\Enum' => 'Selecione o tipo de vínculo.',
            'commission_percent.required' => 'Informe o percentual de comissão.',
            'commission_percent.numeric' => 'Informe um percentual válido.',
            'commission_percent.min' => 'O percentual não pode ser negativo.',
            'commission_percent.max' => 'O percentual não pode passar de 100.',
            'manager_user_id.exists' => 'Selecione um gerente ativo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $cpf = preg_replace('/\D/', '', (string) $this->input('cpf')) ?? '';

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'cpf' => $cpf === '' ? null : $cpf,
            'birth_date' => $this->blank('birth_date'),
            'phone' => trim((string) $this->input('phone')),
            'whatsapp' => $this->blank('whatsapp'),
            'address' => $this->blank('address'),
            'creci_number' => Str::upper(trim((string) $this->input('creci_number'))),
            'creci_state' => Str::upper(trim((string) $this->input('creci_state'))),
            'hired_at' => $this->blank('hired_at'),
            'employment_type' => $this->blank('employment_type'),
            'commission_percent' => $this->decimal('commission_percent'),
            'notes' => $this->blank('notes'),
            'manager_user_id' => $this->filled('manager_user_id') ? $this->input('manager_user_id') : null,
            'password' => $this->filled('password') ? $this->input('password') : null,
            'remove_photo' => $this->boolean('remove_photo'),
        ]);
    }

    private function cpfRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! $this->cpfIsValid($value)) {
                $fail('Informe um CPF válido.');
            }
        };
    }

    private function cpfIsValid(string $digits): bool
    {
        if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        for ($length = 9; $length < 11; $length++) {
            $sum = 0;

            for ($index = 0; $index < $length; $index++) {
                $sum += (int) $digits[$index] * (($length + 1) - $index);
            }

            $check = ((10 * $sum) % 11) % 10;

            if ((int) $digits[$length] !== $check) {
                return false;
            }
        }

        return true;
    }

    private function blank(string $key): ?string
    {
        $value = trim((string) $this->input($key));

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
