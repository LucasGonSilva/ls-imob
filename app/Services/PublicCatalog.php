<?php

namespace App\Services;

use App\Enums\PropertyPurpose;
use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class PublicCatalog
{
    public const CITIES_CACHE = 'public.catalog.cities';

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Property>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Property>
     */
    public function highlights(int $limit = 6): Collection
    {
        $featured = $this->base()
            ->where('is_featured', true)
            ->limit($limit)
            ->get();

        if ($featured->isNotEmpty()) {
            return $featured;
        }

        return $this->base()->limit($limit)->get();
    }

    /**
     * @return list<string>
     */
    public function cities(): array
    {
        return Cache::remember(self::CITIES_CACHE, now()->addHour(), function (): array {
            return Property::query()
                ->listed()
                ->select('city')
                ->distinct()
                ->orderBy('city')
                ->pluck('city')
                ->all();
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Property>
     */
    private function filtered(array $filters): Builder
    {
        $query = $this->base();
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $query->search($term);
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['purpose'])) {
            $query->where('purpose', $filters['purpose']);
        }

        if (! empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }

        $this->constrainPrice(
            $query,
            isset($filters['purpose']) ? (string) $filters['purpose'] : '',
            $filters['price_min'] ?? null,
            $filters['price_max'] ?? null,
        );

        return $query;
    }

    /**
     * @return Builder<Property>
     */
    private function base(): Builder
    {
        return Property::query()
            ->listed()
            ->select([
                'id',
                'code',
                'slug',
                'title',
                'category',
                'purpose',
                'city',
                'neighborhood',
                'state',
                'sale_price',
                'rent_price',
                'published_at',
                'is_featured',
            ])
            ->with('coverImage')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function constrainPrice(Builder $query, string $purpose, mixed $minimum, mixed $maximum): void
    {
        if ($minimum === null && $maximum === null) {
            return;
        }

        $columns = match ($purpose) {
            PropertyPurpose::Rent->value => ['rent_price'],
            PropertyPurpose::Sale->value => ['sale_price'],
            default => ['sale_price', 'rent_price'],
        };

        $query->where(function (Builder $query) use ($columns, $minimum, $maximum): void {
            foreach ($columns as $index => $column) {
                $method = $index === 0 ? 'where' : 'orWhere';

                $query->{$method}(function (Builder $query) use ($column, $minimum, $maximum): void {
                    $query->whereNotNull($column);

                    if ($minimum !== null) {
                        $query->where($column, '>=', $minimum);
                    }

                    if ($maximum !== null) {
                        $query->where($column, '<=', $maximum);
                    }
                });
            }
        });
    }
}
