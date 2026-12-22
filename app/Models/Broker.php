<?php

namespace App\Models;

use App\Enums\EmploymentType;
use Database\Factories\BrokerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'manager_user_id',
    'cpf',
    'birth_date',
    'phone',
    'whatsapp',
    'address',
    'photo_path',
    'creci_number',
    'creci_state',
    'hired_at',
    'employment_type',
    'commission_percent',
    'notes',
])]
class Broker extends Model
{
    /** @use HasFactory<BrokerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'hired_at' => 'date',
            'employment_type' => EmploymentType::class,
            'commission_percent' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    /**
     * @return HasMany<BrokerActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(BrokerActivity::class)->latest();
    }

    public function photoUrl(): ?string
    {
        if ($this->photo_path === null || $this->photo_path === '') {
            return null;
        }

        return '/storage/'.ltrim($this->photo_path, '/');
    }
}
