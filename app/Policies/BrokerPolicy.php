<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Broker;
use App\Models\User;

class BrokerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin || $user->role === UserRole::Manager;
    }

    public function view(User $user, Broker $broker): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Manager) {
            return $broker->manager_user_id === $user->id;
        }

        return $user->role === UserRole::Broker && $user->is($broker->user);
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Broker $broker): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function updateProfile(User $user, Broker $broker): bool
    {
        return $user->role === UserRole::Broker && $user->is($broker->user);
    }

    public function activate(User $user, Broker $broker): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function deactivate(User $user, Broker $broker): bool
    {
        return $user->role === UserRole::Admin && $user->isNot($broker->user);
    }
}
