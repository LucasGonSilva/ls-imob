<?php

namespace App\Services;

use App\Enums\PropertyCategory;
use App\Enums\PropertyPurpose;
use App\Models\Property;
use App\Models\PropertyFeature;
use App\Models\PropertyImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveProperty
{
    public function __construct(private PropertyImageStorage $images) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(?Property $property, array $data): Property
    {
        $written = [];
        $removedPaths = [];

        try {
            $saved = DB::transaction(function () use ($property, $data, &$written, &$removedPaths): Property {
                $current = $property;
                $attributes = $this->attributes($data, $current);
                $saved = $current === null
                    ? Property::query()->create($attributes)
                    : tap($current)->update($attributes);

                $this->syncFeatures($saved, $data['features'] ?? []);
                $removedPaths = $this->removeImages($saved, $data['remove_image_ids'] ?? []);
                $this->reorderImages($saved, $data['image_order'] ?? []);
                $this->appendImages($saved, $this->uploads($data['images'] ?? []), $written);
                $this->assignCover($saved, $data['cover_image_id'] ?? null);

                return $saved->load(['images', 'features']);
            });
        } catch (Throwable $exception) {
            $this->images->deletePaths($written);

            throw $exception;
        }

        $this->images->deletePaths($removedPaths);

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Property $current): array
    {
        $category = $data['category'] instanceof PropertyCategory
            ? $data['category']
            : PropertyCategory::from($data['category']);
        $purpose = $data['purpose'] instanceof PropertyPurpose
            ? $data['purpose']
            : PropertyPurpose::from($data['purpose']);
        $published = (bool) $data['is_published'];

        $attributes = [
            'code' => $data['code'],
            'title' => $data['title'],
            'slug' => $this->slug($data['title'], $data['code'], $current?->id),
            'description' => $data['description'],
            'category' => $category,
            'purpose' => $purpose,
            'availability' => $data['availability'],
            'sale_price' => $purpose->acceptsSale() ? $data['sale_price'] : null,
            'rent_price' => $purpose->acceptsRent() ? $data['rent_price'] : null,
            'address' => $data['address'],
            'neighborhood' => $data['neighborhood'],
            'city' => $data['city'],
            'state' => $data['state'],
            'details' => $this->details($category, $data['details'] ?? []),
            'is_published' => $published,
            'is_featured' => (bool) $data['is_featured'],
            'published_at' => $published ? ($current?->published_at ?? now()) : null,
        ];

        if (array_key_exists('user_id', $data)) {
            $attributes['user_id'] = $data['user_id'] === null || $data['user_id'] === ''
                ? null
                : (int) $data['user_id'];
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, int|float>
     */
    private function details(PropertyCategory $category, array $input): array
    {
        $details = [];

        foreach ($category->detailFields() as $key => $field) {
            if (! array_key_exists($key, $input) || $input[$key] === null || $input[$key] === '') {
                continue;
            }

            $details[$key] = $field['type'] === 'integer'
                ? (int) $input[$key]
                : round((float) $input[$key], 2);
        }

        return $details;
    }

    /**
     * @param  list<string>  $names
     */
    private function syncFeatures(Property $property, array $names): void
    {
        $ids = [];

        foreach ($names as $name) {
            $feature = PropertyFeature::query()
                ->whereRaw('lower(name) = ?', [Str::lower($name)])
                ->first();

            if ($feature === null) {
                $feature = PropertyFeature::query()->create(['name' => $name]);
            }

            $ids[] = $feature->id;
        }

        $property->features()->sync($ids);
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<string>
     */
    private function removeImages(Property $property, array $ids): array
    {
        $images = $property->images()
            ->whereIn('id', Arr::map($ids, fn ($id) => (int) $id))
            ->get();

        $paths = $images->pluck('path')->all();

        PropertyImage::query()->whereKey($images->modelKeys())->delete();

        return $paths;
    }

    /**
     * @param  list<int|string>  $order
     */
    private function reorderImages(Property $property, array $order): void
    {
        $remaining = $property->images()->get()->keyBy('id');
        $position = 1;

        foreach ($order as $id) {
            $image = $remaining->get((int) $id);

            if ($image === null) {
                continue;
            }

            $image->update(['position' => $position]);
            $remaining->forget($image->id);
            $position++;
        }

        foreach ($remaining as $image) {
            $image->update(['position' => $position]);
            $position++;
        }
    }

    /**
     * @param  list<UploadedFile>  $uploads
     * @param  list<string>  $written
     */
    private function appendImages(Property $property, array $uploads, array &$written): void
    {
        $count = $property->images()->count() + count($uploads);

        if ($count > PropertyImageStorage::MAX_IMAGES) {
            throw ValidationException::withMessages([
                'images' => 'Um imóvel pode ter no máximo '.PropertyImageStorage::MAX_IMAGES.' fotos.',
            ]);
        }

        $position = ((int) $property->images()->max('position')) + 1;

        foreach ($uploads as $upload) {
            $path = $this->images->store($upload, $property->id);
            $written[] = $path;

            $property->images()->create([
                'path' => $path,
                'original_name' => Str::limit(basename($upload->getClientOriginalName()), 180, ''),
                'position' => $position,
                'is_cover' => false,
            ]);

            $position++;
        }
    }

    private function assignCover(Property $property, mixed $coverId): void
    {
        $images = $property->images()->orderBy('position')->orderBy('id')->get();

        if ($images->isEmpty()) {
            return;
        }

        $cover = $images->firstWhere('id', (int) $coverId) ?? $images->first();

        $property->images()->update(['is_cover' => false]);
        $cover->update(['is_cover' => true]);
    }

    /**
     * @return list<UploadedFile>
     */
    private function uploads(mixed $images): array
    {
        if ($images instanceof UploadedFile) {
            return [$images];
        }

        if (! is_array($images)) {
            return [];
        }

        return array_values(array_filter(
            $images,
            fn ($image) => $image instanceof UploadedFile,
        ));
    }

    private function slug(string $title, string $code, ?int $ignoreId): string
    {
        $base = Str::slug($title.' '.$code);
        $base = $base !== '' ? $base : 'imovel';
        $candidate = $base;
        $suffix = 2;

        while (Property::withTrashed()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
