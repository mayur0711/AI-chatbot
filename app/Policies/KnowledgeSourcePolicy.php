<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\KnowledgeSource;

class KnowledgeSourcePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function create(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function approve(Admin $admin, KnowledgeSource $source): bool
    {
        return $admin->is_active;
    }

    public function delete(Admin $admin, KnowledgeSource $source): bool
    {
        return $admin->isSuperAdmin();
    }
}
