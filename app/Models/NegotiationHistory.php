<?php

namespace App\Models;

use App\Enums\NegotiationStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['negotiation_id', 'user_id', 'from_stage', 'to_stage', 'body'])]
class NegotiationHistory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_stage' => NegotiationStage::class,
            'to_stage' => NegotiationStage::class,
        ];
    }

    /**
     * @return BelongsTo<Negotiation, $this>
     */
    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(Negotiation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
