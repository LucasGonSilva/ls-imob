<?php

namespace App\Models;

use App\Enums\ContactOrigin;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'property_id',
    'name',
    'phone',
    'whatsapp',
    'email',
    'message',
    'notes',
    'origin',
    'price_min',
    'price_max',
])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => ContactOrigin::class,
            'price_min' => 'decimal:2',
            'price_max' => 'decimal:2',
        ];
    }

    /**
     * @param  Builder<Lead>  $query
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
            $query->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('whatsapp', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('message', 'like', $like);
        });
    }

    /**
     * Imóvel citado na mensagem recebida pelo site.
     *
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsToMany<Property, $this>
     */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'lead_interests')->withTimestamps();
    }

    /**
     * @return HasMany<ContactHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ContactHistory::class)->latest();
    }

    /**
     * @return HasMany<Visit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->orderByDesc('scheduled_at');
    }

    /**
     * @return HasMany<Negotiation, $this>
     */
    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class)->latest('updated_at');
    }
}
