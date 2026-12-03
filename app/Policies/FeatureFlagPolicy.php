<?php

namespace App\Policies;

use App\Models\FeatureFlag;
use App\Models\User;

class FeatureFlagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, FeatureFlag $flag): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->canManageFlags();
    }

    public function update(User $user, FeatureFlag $flag): bool
    {
        return $user->canManageFlags();
    }

    public function toggleKillSwitch(User $user, FeatureFlag $flag): bool
    {
        return $user->canManageFlags();
    }

    public function delete(User $user, FeatureFlag $flag): bool
    {
        return $user->isAdmin();
    }
}
