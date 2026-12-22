<?php

namespace App\Support;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Str;

class PublicPropertyPresenter
{
    public function __construct(private WhatsAppLink $whatsapp) {}

    /**
     * @return array<string, mixed>
     */
    public function card(Property $property): array
    {
        $cover = $property->relationLoaded('images')
            ? $property->images->firstWhere('is_cover', true)
            : $property->coverImage;

        return [
            'slug' => $property->slug,
            'code' => $property->code,
            'title' => $property->title,
            'category' => $property->category->label(),
            'purpose' => $property->purpose->label(),
            'neighborhood' => $property->neighborhood,
            'city' => $property->city,
            'state' => $property->state,
            'priceLabel' => $property->priceLabel(),
            'coverUrl' => $cover?->url(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function page(Property $property): array
    {
        $description = trim(preg_replace('/\s+/', ' ', $property->description) ?? '');
        $card = $this->card($property);
        $coverUrl = $card['coverUrl'];

        return [
            ...$card,
            'id' => $property->id,
            'description' => $property->description,
            'summary' => Str::limit($description, 160, ''),
            'address' => $property->address,
            'availability' => $property->availability->value,
            'availabilityLabel' => $property->availability->label(),
            'purpose' => $property->purpose->label(),
            'isAvailable' => $property->availability->value === 'disponivel',
            'details' => collect($property->category->detailFields())
                ->map(function (array $field, string $key) use ($property): ?array {
                    $value = ($property->details ?? [])[$key] ?? null;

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
                ->values(),
            'features' => $property->features->pluck('name')->values(),
            'images' => $property->images->map(fn (PropertyImage $image): array => [
                'url' => $image->url(),
                'name' => $image->original_name,
                'isCover' => $image->is_cover,
            ])->values(),
            'whatsappUrl' => $this->whatsapp->forProperty($property),
            'url' => route('public.properties.show', ['property' => $property->slug]),
            'image' => $coverUrl !== null ? url($coverUrl) : null,
        ];
    }
}
