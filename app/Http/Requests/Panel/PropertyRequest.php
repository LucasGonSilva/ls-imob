<?php

namespace App\Http\Requests\Panel;

use App\Enums\PropertyAvailability;
use App\Enums\PropertyCategory;
use App\Enums\PropertyPurpose;
use App\Enums\UserRole;
use App\Models\Broker;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertyImageStorage;
use App\Support\BrazilianStates;
use App\Support\PropertyAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        if ($property instanceof Property) {
            return $this->user()?->can('update', $property) ?? false;
        }

        return $this->user()?->can('create', Property::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $property = $this->route('property');
        $category = PropertyCategory::tryFrom((string) $this->input('category'));

        $rules = [
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/',
                Rule::unique(Property::class, 'code')->ignore($property instanceof Property ? $property->id : null),
            ],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['required', new Enum(PropertyCategory::class)],
            'purpose' => ['required', new Enum(PropertyPurpose::class)],
            'availability' => ['required', new Enum(PropertyAvailability::class)],
            'sale_price' => [
                Rule::requiredIf(fn () => in_array($this->input('purpose'), [PropertyPurpose::Sale->value, PropertyPurpose::SaleAndRent->value], true)),
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
            ],
            'rent_price' => [
                Rule::requiredIf(fn () => in_array($this->input('purpose'), [PropertyPurpose::Rent->value, PropertyPurpose::SaleAndRent->value], true)),
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
            ],
            'address' => ['required', 'string', 'max:180'],
            'neighborhood' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', Rule::in(array_keys(BrazilianStates::names()))],
            'is_published' => ['boolean'],
            'is_featured' => ['boolean'],
            'details' => ['nullable', 'array'],
            'features' => ['nullable', 'array', 'max:30'],
            'features.*' => ['string', 'max:40'],
            'images' => ['nullable', 'array', 'max:'.PropertyImageStorage::MAX_IMAGES],
            'images.*' => [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:'.PropertyImageStorage::MAX_KILOBYTES,
                'dimensions:max_width='.PropertyImageStorage::MAX_EDGE.',max_height='.PropertyImageStorage::MAX_EDGE,
            ],
            'image_order' => ['nullable', 'array'],
            'image_order.*' => ['integer'],
            'cover_image_id' => ['nullable', 'integer'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists(User::class, 'id')->whereNull('deleted_at')->whereNull('deactivated_at'),
            ],
            'share_ids' => ['nullable', 'array', 'max:30'],
            'share_ids.*' => [
                'integer',
                'distinct',
                Rule::exists(User::class, 'id')->whereNull('deleted_at')->whereNull('deactivated_at'),
            ],
        ];

        foreach ($category?->detailFields() ?? [] as $key => $field) {
            $rules['details.'.$key] = [
                $field['required'] ? 'required' : 'nullable',
                $field['type'] === 'integer' ? 'integer' : 'numeric',
                'min:0',
                $field['type'] === 'integer' ? 'max:999' : 'max:99999999',
            ];
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $category = PropertyCategory::from((string) $this->input('category'));
                $allowed = array_keys($category->detailFields());

                foreach (array_keys((array) $this->input('details', [])) as $key) {
                    if (! in_array($key, $allowed, true)) {
                        $validator->errors()->add('details.'.$key, 'Este dado não se aplica à categoria escolhida.');
                    }
                }

                $property = $this->route('property');
                $existing = $property instanceof Property ? $property->images()->count() : 0;
                $removing = $property instanceof Property
                    ? $property->images()->whereIn('id', (array) $this->input('remove_image_ids', []))->count()
                    : 0;
                $adding = count($this->file('images', []) ?? []);

                if ($existing - $removing + $adding > PropertyImageStorage::MAX_IMAGES) {
                    $validator->errors()->add('images', 'Um imóvel pode ter no máximo '.PropertyImageStorage::MAX_IMAGES.' fotos.');
                }
            },
            function (Validator $validator): void {
                $user = $this->user();

                if (! $user instanceof User) {
                    return;
                }

                $property = $this->route('property');
                $property = $property instanceof Property ? $property : null;

                if (! PropertyAccess::canAssign($user, $property) && $this->exists('user_id')) {
                    $expected = $property?->user_id;
                    $given = $this->filled('user_id') ? (int) $this->input('user_id') : null;
                    $creatingAsSelf = $property === null
                        && $user->role === UserRole::Broker
                        && ($given === null || $given === $user->id);

                    if (! $creatingAsSelf && $given !== $expected) {
                        $validator->errors()->add('user_id', 'O responsável deste imóvel não pode ser alterado.');
                    }
                }

                if ($user->role === UserRole::Manager && $this->filled('user_id') && PropertyAccess::canAssign($user, $property)) {
                    $target = (int) $this->input('user_id');
                    $manages = $target === $user->id || Broker::query()
                        ->where('user_id', $target)
                        ->where('manager_user_id', $user->id)
                        ->exists();

                    if (! $manages) {
                        $validator->errors()->add('user_id', 'Escolha um corretor da sua equipe ou deixe o acervo do escritório.');
                    }
                }

                if ($user->role === UserRole::Manager && PropertyAccess::canShare($user, $property) && $this->exists('share_ids')) {
                    $allowed = Broker::query()
                        ->where('manager_user_id', $user->id)
                        ->pluck('user_id')
                        ->push($user->id)
                        ->map(fn (mixed $id): int => (int) $id);

                    foreach ((array) $this->input('share_ids', []) as $id) {
                        if (! $allowed->contains((int) $id)) {
                            $validator->errors()->add('share_ids', 'Compartilhe apenas com a sua equipe.');

                            break;
                        }
                    }
                }

                if (! PropertyAccess::canShare($user, $property) && $this->exists('share_ids')) {
                    $current = $property === null
                        ? []
                        : $property->shares()->allRelatedIds()->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();
                    $given = collect((array) $this->input('share_ids', []))->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();

                    if ($given !== $current) {
                        $validator->errors()->add('share_ids', 'Você não pode alterar o compartilhamento deste imóvel.');
                    }
                }

                $responsible = $this->filled('user_id') ? (int) $this->input('user_id') : null;

                if ($user->role === UserRole::Broker) {
                    $responsible = $property?->user_id ?? $user->id;
                }

                if ($responsible !== null && in_array($responsible, array_map(intval(...), (array) $this->input('share_ids', [])), true)) {
                    $validator->errors()->add('share_ids', 'O responsável não entra na lista de compartilhamento.');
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
            'code.required' => 'Informe o código do imóvel.',
            'code.unique' => 'Este código já está em uso.',
            'code.regex' => 'Use letras, números, ponto, hífen ou sublinhado no código.',
            'title.required' => 'Informe o título.',
            'description.required' => 'Informe a descrição.',
            'category.required' => 'Selecione a categoria.',
            'purpose.required' => 'Selecione a finalidade.',
            'availability.required' => 'Selecione a disponibilidade.',
            'sale_price.required' => 'Informe o valor de venda.',
            'rent_price.required' => 'Informe o valor de aluguel.',
            'address.required' => 'Informe o endereço.',
            'neighborhood.required' => 'Informe o bairro ou a região.',
            'city.required' => 'Informe a cidade.',
            'state.required' => 'Selecione o estado.',
            'state.in' => 'Selecione o estado.',
            'details.bedrooms.required' => 'Informe a quantidade de quartos.',
            'details.bathrooms.required' => 'Informe a quantidade de banheiros.',
            'details.total_area.required' => 'Informe a área total.',
            'images.max' => 'Um imóvel pode ter no máximo '.PropertyImageStorage::MAX_IMAGES.' fotos.',
            'images.*.image' => 'Envie apenas imagens JPG, PNG ou WebP.',
            'images.*.mimes' => 'Envie apenas imagens JPG, PNG ou WebP.',
            'images.*.extensions' => 'Envie apenas imagens JPG, PNG ou WebP.',
            'images.*.max' => 'Cada foto pode ter no máximo 12 MB.',
            'images.*.dimensions' => 'Cada foto pode ter no máximo 4.500 pixels de largura ou altura.',
            'features.max' => 'Informe no máximo 30 características.',
            'features.*.max' => 'Cada característica pode ter no máximo 40 caracteres.',
            'user_id.exists' => 'Escolha um responsável ativo.',
            'share_ids.max' => 'Compartilhe com no máximo 30 pessoas.',
            'share_ids.*.exists' => 'Escolha pessoas ativas para o compartilhamento.',
            'share_ids.*.distinct' => 'Escolha cada pessoa uma vez.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $details = $this->input('details', []);

        if (is_array($details)) {
            foreach ($details as $key => $value) {
                if (is_string($value)) {
                    $details[$key] = $this->decimal($value);
                }
            }
        }

        $features = [];

        foreach ((array) $this->input('features', []) as $feature) {
            $name = Str::squish((string) $feature);
            $key = Str::lower($name);

            if ($name !== '' && ! array_key_exists($key, $features)) {
                $features[$key] = $name;
            }
        }

        foreach (preg_split('/[,;\n]+/', (string) $this->input('new_features', '')) ?: [] as $feature) {
            $name = Str::squish($feature);
            $key = Str::lower($name);

            if ($name !== '' && ! array_key_exists($key, $features)) {
                $features[$key] = $name;
            }
        }

        $payload = [
            'code' => Str::squish((string) $this->input('code')),
            'title' => Str::squish((string) $this->input('title')),
            'sale_price' => $this->decimal($this->input('sale_price')),
            'rent_price' => $this->decimal($this->input('rent_price')),
            'state' => Str::upper(Str::squish((string) $this->input('state'))),
            'details' => is_array($details) ? $details : [],
            'features' => array_values($features),
            'is_published' => $this->boolean('is_published'),
            'is_featured' => $this->boolean('is_featured'),
            'cover_image_id' => $this->filled('cover_image_id') ? $this->input('cover_image_id') : null,
        ];

        if ($this->exists('user_id')) {
            $payload['user_id'] = $this->filled('user_id') ? (int) $this->input('user_id') : null;
        }

        if ($this->exists('share_ids')) {
            $payload['share_ids'] = collect((array) $this->input('share_ids'))
                ->filter(fn (mixed $id): bool => $id !== null && $id !== '')
                ->map(fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        $this->merge($payload);
    }

    private function decimal(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim(str_replace(',', '.', $value));

        return $value === '' ? null : $value;
    }
}
