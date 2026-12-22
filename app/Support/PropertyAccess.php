<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Broker;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PropertyAccess
{
    /**
     * @param  Builder<Property>  $query
     */
    public static function constrain(Builder $query, User $user): void
    {
        if ($user->role === UserRole::Admin) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->whereNull('user_id')
                ->orWhere('user_id', $user->id)
                ->orWhereHas('shares', fn (Builder $query) => $query->where('users.id', $user->id));

            if ($user->role === UserRole::Manager) {
                $query->orWhereIn('user_id', Broker::query()
                    ->select('user_id')
                    ->where('manager_user_id', $user->id));
            }
        });
    }

    public static function allows(User $user, Property $property): bool
    {
        if ($user->role === UserRole::Admin || $property->user_id === null || $property->user_id === $user->id) {
            return true;
        }

        if ($property->shares()->whereKey($user->id)->exists()) {
            return true;
        }

        return self::managesOwner($user, $property->user_id);
    }

    public static function canDelete(User $user, Property $property): bool
    {
        if ($user->role === UserRole::Admin || $property->user_id === null || $property->user_id === $user->id) {
            return true;
        }

        return self::managesOwner($user, $property->user_id);
    }

    public static function canShare(User $user, ?Property $property): bool
    {
        if ($property === null || $user->role === UserRole::Admin || $property->user_id === $user->id) {
            return true;
        }

        if ($user->role !== UserRole::Manager) {
            return false;
        }

        return $property->user_id === null || self::managesOwner($user, $property->user_id);
    }

    public static function canAssign(User $user, ?Property $property = null): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role !== UserRole::Manager) {
            return false;
        }

        if ($property === null || $property->user_id === null || $property->user_id === $user->id) {
            return true;
        }

        return self::managesOwner($user, $property->user_id);
    }

    private static function managesOwner(User $user, ?int $ownerId): bool
    {
        if ($user->role !== UserRole::Manager || $ownerId === null) {
            return false;
        }

        return Broker::query()
            ->where('user_id', $ownerId)
            ->where('manager_user_id', $user->id)
            ->exists();
    }
}
