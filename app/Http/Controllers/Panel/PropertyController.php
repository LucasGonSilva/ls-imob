<?php

namespace App\Http\Controllers\Panel;

use App\Enums\PropertyAvailability;
use App\Enums\PropertyCategory;
use App\Enums\PropertyPurpose;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\PropertyRequest;
use App\Models\Broker;
use App\Models\Property;
use App\Models\PropertyFeature;
use App\Models\PropertyImage;
use App\Models\User;
use App\Services\SaveProperty;
use App\Support\BrazilianStates;
use App\Support\PropertyAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Property::class);

        $term = $request->string('q')->trim()->toString();

        $properties = Property::portfolio()
            ->select([
                'id',
                'user_id',
                'code',
                'title',
                'category',
                'purpose',
                'availability',
                'sale_price',
                'rent_price',
                'city',
                'neighborhood',
                'is_published',
                'is_featured',
                'created_at',
            ])
            ->with(['coverImage', 'responsible:id,name'])
            ->search($term)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Property $property): array => $this->summary($property));

        return Inertia::render('Panel/Properties/Index', [
            'filters' => ['q' => $term],
            'properties' => $properties,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Property::class);

        return Inertia::render('Panel/Properties/Form', [
            'property' => null,
            'options' => $this->options($request->user(), null),
        ]);
    }

    public function store(PropertyRequest $request, SaveProperty $recorder): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $this->responsibleId($request, null);
        $property = $recorder->save(null, $data);
        $property->shares()->sync($data['share_ids'] ?? []);

        return redirect()
            ->route('panel.properties.show', $property)
            ->with('success', 'Imóvel cadastrado.');
    }

    public function show(Request $request, Property $property): Response
    {
        $this->authorize('view', $property);

        $property->load(['images', 'features', 'responsible:id,name', 'shares:id,name']);

        return Inertia::render('Panel/Properties/Show', [
            'property' => [
                ...$this->detail($property),
                'canDelete' => $request->user()->can('delete', $property),
            ],
        ]);
    }

    public function edit(Request $request, Property $property): Response
    {
        $this->authorize('update', $property);

        $property->load(['images', 'features', 'responsible:id,name', 'shares:id,name']);

        return Inertia::render('Panel/Properties/Form', [
            'property' => $this->formProperty($property),
            'options' => $this->options($request->user(), $property),
        ]);
    }

    public function update(PropertyRequest $request, Property $property, SaveProperty $recorder): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $this->responsibleId($request, $property);
        $recorder->save($property, $data);

        if (PropertyAccess::canShare($request->user(), $property)) {
            $property->shares()->sync($data['share_ids'] ?? []);
        }

        return redirect()
            ->route('panel.properties.show', $property)
            ->with('success', 'Imóvel atualizado.');
    }

    public function destroy(Property $property): RedirectResponse
    {
        $this->authorize('delete', $property);

        $property->delete();

        return redirect()
            ->route('panel.properties.index')
            ->with('success', 'Imóvel excluído.');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Property $property): array
    {
        $cover = $property->relationLoaded('images')
            ? $property->images->firstWhere('is_cover', true)
            : $property->coverImage;

        return [
            'id' => $property->id,
            'code' => $property->code,
            'title' => $property->title,
            'category' => $property->category->label(),
            'purpose' => $property->purpose->label(),
            'availability' => $property->availability->label(),
            'city' => $property->city,
            'neighborhood' => $property->neighborhood,
            'priceLabel' => $property->priceLabel(),
            'isPublished' => $property->is_published,
            'isFeatured' => $property->is_featured,
            'coverUrl' => $cover?->url(),
            'responsible' => $this->responsibleName($property),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Property $property): array
    {
        $details = collect($property->category->detailFields())
            ->map(function (array $field, string $key) use ($property): ?array {
                $value = $property->details[$key] ?? null;

                if ($value === null || $value === '') {
                    return null;
                }

                return [
                    'label' => $field['label'],
                    'value' => $field['type'] === 'decimal'
                        ? number_format((float) $value, 2, ',', '.')
                        : (string) $value,
                ];
            })
            ->filter()
            ->values();

        return [
            ...$this->summary($property),
            'description' => $property->description,
            'address' => $property->address,
            'state' => $property->state,
            'details' => $details,
            'features' => $property->features->pluck('name')->values(),
            'sharedWith' => $property->relationLoaded('shares')
                ? $property->shares->sortBy('name')->pluck('name')->values()
                : [],
            'images' => $property->images->map(fn (PropertyImage $image): array => [
                'id' => $image->id,
                'url' => $image->url(),
                'isCover' => $image->is_cover,
                'name' => $image->original_name,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formProperty(Property $property): array
    {
        return [
            'id' => $property->id,
            'code' => $property->code,
            'title' => $property->title,
            'description' => $property->description,
            'category' => $property->category->value,
            'purpose' => $property->purpose->value,
            'availability' => $property->availability->value,
            'sale_price' => $this->moneyInput($property->sale_price),
            'rent_price' => $this->moneyInput($property->rent_price),
            'address' => $property->address,
            'neighborhood' => $property->neighborhood,
            'city' => $property->city,
            'state' => $property->state,
            'is_published' => $property->is_published,
            'is_featured' => $property->is_featured,
            'user_id' => $property->user_id,
            'share_ids' => $property->relationLoaded('shares') ? $property->shares->pluck('id')->values() : [],
            'details' => $property->details ?? [],
            'features' => $property->features->pluck('name')->values(),
            'images' => $property->images->map(fn (PropertyImage $image): array => [
                'id' => $image->id,
                'url' => $image->url(),
                'is_cover' => $image->is_cover,
                'name' => $image->original_name,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(User $user, ?Property $property): array
    {
        return [
            'categories' => collect(PropertyCategory::cases())->map(fn (PropertyCategory $category): array => [
                'value' => $category->value,
                'label' => $category->label(),
                'fields' => collect($category->detailFields())->map(fn (array $field, string $key): array => [
                    'key' => $key,
                    'label' => $field['label'],
                    'required' => $field['required'],
                    'decimal' => $field['type'] === 'decimal',
                ])->values(),
            ])->values(),
            'purposes' => collect(PropertyPurpose::cases())->map(fn (PropertyPurpose $purpose): array => [
                'value' => $purpose->value,
                'label' => $purpose->label(),
                'sale' => $purpose->acceptsSale(),
                'rent' => $purpose->acceptsRent(),
            ])->values(),
            'availabilities' => collect(PropertyAvailability::cases())->map(fn (PropertyAvailability $availability): array => [
                'value' => $availability->value,
                'label' => $availability->label(),
            ])->values(),
            'states' => collect(BrazilianStates::names())->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])->values(),
            'features' => PropertyFeature::query()->orderBy('name')->pluck('name')->values(),
            'canAssign' => PropertyAccess::canAssign($user, $property),
            'canShare' => PropertyAccess::canShare($user, $property),
            'responsibleLabel' => $property === null
                ? ($user->role === UserRole::Broker ? $user->name : 'Acervo do escritório')
                : $this->responsibleName($property),
            'brokers' => $this->assignableUsers($user),
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function assignableUsers(User $actor): array
    {
        $query = User::query()->whereNull('deactivated_at')->orderBy('name');

        if ($actor->role === UserRole::Manager) {
            $ids = Broker::query()
                ->where('manager_user_id', $actor->id)
                ->pluck('user_id')
                ->push($actor->id);

            $query->whereIn('id', $ids);
        }

        return $query->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->all();
    }

    private function responsibleId(PropertyRequest $request, ?Property $property): ?int
    {
        $user = $request->user();

        if ($user->role === UserRole::Broker || ! PropertyAccess::canAssign($user, $property)) {
            if ($property === null) {
                return $user->role === UserRole::Broker ? $user->id : null;
            }

            return $property->user_id;
        }

        $validated = $request->validated();

        if (! array_key_exists('user_id', $validated)) {
            return $property?->user_id;
        }

        $value = $validated['user_id'];

        return $value === null || $value === '' ? null : (int) $value;
    }

    private function responsibleName(Property $property): string
    {
        if ($property->user_id === null) {
            return 'Acervo do escritório';
        }

        return $property->responsible?->name ?? 'Responsável removido';
    }

    private function moneyInput(float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return str_replace('.', ',', number_format((float) $value, 2, '.', ''));
    }
}
