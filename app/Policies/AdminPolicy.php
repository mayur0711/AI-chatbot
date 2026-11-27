<?php

namespace App\Policies;

use App\Models\Admin;

class AdminPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function create(Admin $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function update(Admin $actor, Admin $target): bool
    {
        return $actor->isSuperAdmin();
    }

    public function toggleActive(Admin $actor, Admin $target): bool
    {
        return $actor->isSuperAdmin() && $actor->id !== $target->id;
    }
}
