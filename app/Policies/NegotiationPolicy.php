<?php

namespace App\Policies;

use App\Models\Negotiation;
use App\Models\User;

class NegotiationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Negotiation $negotiation): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Negotiation $negotiation): bool
    {
        return true;
    }

    public function delete(User $user, Negotiation $negotiation): bool
    {
        return true;
    }
}
