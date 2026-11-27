<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Chatbot;

class ChatbotPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function view(Admin $admin, Chatbot $chatbot): bool
    {
        return $admin->is_active;
    }

    public function create(Admin $admin): bool
    {
        return $admin->isSuperAdmin();
    }

    public function update(Admin $admin, Chatbot $chatbot): bool
    {
        return $admin->is_active;
    }

    public function delete(Admin $admin, Chatbot $chatbot): bool
    {
        return $admin->isSuperAdmin();
    }
}
