<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Lead;

class LeadPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function update(Admin $admin, Lead $lead): bool
    {
        return $admin->is_active;
    }

    public function export(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function delete(Admin $admin, Lead $lead): bool
    {
        return $admin->isSuperAdmin();
    }
}
