<?php

namespace App\Http\Requests\Panel;

use App\Models\Broker;
use App\Services\BrokerPhotoStorage;
use Illuminate\Foundation\Http\FormRequest;

class BrokerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $broker = $this->route('broker');

        return $broker instanceof Broker && ($this->user()?->can('updateProfile', $broker) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'phone' => ['required', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:'.BrokerPhotoStorage::MAX_KILOBYTES, 'dimensions:max_width='.BrokerPhotoStorage::MAX_EDGE.',max_height='.BrokerPhotoStorage::MAX_EDGE],
            'remove_photo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'birth_date.date' => 'Informe uma data de nascimento válida.',
            'birth_date.before' => 'A data de nascimento precisa ser anterior a hoje.',
            'phone.required' => 'Informe o telefone.',
            'photo.image' => 'Envie uma imagem JPG, PNG ou WebP.',
            'photo.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'photo.extensions' => 'Envie uma imagem JPG, PNG ou WebP.',
            'photo.max' => 'A fotografia pode ter no máximo 5 MB.',
            'photo.dimensions' => 'A fotografia pode ter no máximo 4.500 pixels de largura ou altura.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'birth_date' => $this->blank('birth_date'),
            'phone' => trim((string) $this->input('phone')),
            'whatsapp' => $this->blank('whatsapp'),
            'address' => $this->blank('address'),
            'notes' => $this->blank('notes'),
            'remove_photo' => $this->boolean('remove_photo'),
        ]);
    }

    private function blank(string $key): ?string
    {
        $value = trim((string) $this->input($key));

        return $value === '' ? null : $value;
    }
}
