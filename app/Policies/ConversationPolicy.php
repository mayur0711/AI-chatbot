<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Conversation;

class ConversationPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function view(Admin $admin, Conversation $conversation): bool
    {
        return $admin->is_active;
    }

    public function addNote(Admin $admin, Conversation $conversation): bool
    {
        return $admin->is_active;
    }
}
