<?php

namespace App\Models;

use App\Enums\NegotiationStage;
use Database\Factories\NegotiationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['lead_id', 'property_id', 'stage', 'notes', 'closed_at'])]
class Negotiation extends Model
{
    /** @use HasFactory<NegotiationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => NegotiationStage::class,
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    /**
     * @return HasMany<NegotiationHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(NegotiationHistory::class)->latest();
    }
}
