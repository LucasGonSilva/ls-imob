<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Support\PropertyAccess;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Property $property): bool
    {
        return PropertyAccess::allows($user, $property);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Property $property): bool
    {
        return PropertyAccess::allows($user, $property);
    }

    public function delete(User $user, Property $property): bool
    {
        return PropertyAccess::canDelete($user, $property);
    }
}
