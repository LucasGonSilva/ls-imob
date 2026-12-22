<?php

namespace App\Models;

use App\Enums\PropertyAvailability;
use App\Enums\PropertyCategory;
use App\Enums\PropertyPurpose;
use App\Support\PropertyAccess;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Number;

#[Fillable([
    'user_id',
    'code',
    'title',
    'slug',
    'description',
    'category',
    'purpose',
    'availability',
    'sale_price',
    'rent_price',
    'address',
    'neighborhood',
    'city',
    'state',
    'details',
    'is_published',
    'is_featured',
    'published_at',
])]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => PropertyCategory::class,
            'purpose' => PropertyPurpose::class,
            'availability' => PropertyAvailability::class,
            'sale_price' => 'decimal:2',
            'rent_price' => 'decimal:2',
            'details' => 'array',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Property>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->where('code', 'like', $like)
                ->orWhere('title', 'like', $like)
                ->orWhere('city', 'like', $like)
                ->orWhere('neighborhood', 'like', $like)
                ->orWhere('description', 'like', $like);
        });
    }

    /**
     * @param  Builder<Property>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<Property>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->published()->where('availability', PropertyAvailability::Available);
    }

    /**
     * @param  Builder<Property>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        PropertyAccess::constrain($query, $user);
    }

    /**
     * @return Builder<Property>
     */
    public static function portfolio(): Builder
    {
        $query = static::query();
        $user = auth()->user();

        if ($user instanceof User) {
            $query->visibleTo($user);
        }

        return $query;
    }

    /**
     * @param  Builder<Property>  $query
     * @param  mixed  $value
     * @return Builder<Property>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $query = parent::resolveRouteBindingQuery($query, $value, $field);

        if ($field === 'slug') {
            $query->where('is_published', true);
        }

        return $query;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function shares(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'property_shares');
    }

    /**
     * @return HasMany<PropertyImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasOne<PropertyImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->where('is_cover', true);
    }

    /**
     * @return BelongsToMany<PropertyFeature, $this>
     */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(PropertyFeature::class, 'feature_property')->orderBy('name');
    }

    public function priceLabel(): string
    {
        $parts = [];

        if ($this->sale_price !== null) {
            $parts[] = 'Venda '.self::money($this->sale_price);
        }

        if ($this->rent_price !== null) {
            $parts[] = 'Aluguel '.self::money($this->rent_price);
        }

        return $parts === [] ? 'Sem valor informado' : implode(' · ', $parts);
    }

    private static function money(float|string $value): string
    {
        return Number::currency((float) $value, in: 'BRL', locale: 'pt_BR');
    }
}
