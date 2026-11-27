<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminRole;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AdminActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-admins');

        $admins = Admin::query()
            ->orderByDesc('role')
            ->orderBy('name')
            ->get();

        return view('admin.users.index', [
            'admins' => $admins,
            'roles' => AdminRole::cases(),
        ]);
    }

    public function store(Request $request, AdminActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('manage-admins');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', Password::min(10)->mixedCase()->numbers()],
            'role' => ['required', Rule::enum(AdminRole::class)],
        ]);

        $created = Admin::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $logger->log($actor, 'admin.user_created', Admin::class, $created->id, [
            'created_email' => $created->email,
            'role' => $created->role->value,
        ], $request);

        return redirect()->route('admin.users.index')
            ->with('status', "Administrator {$created->name} created.");
    }

    public function toggleActive(Request $request, Admin $adminUser, AdminActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('manage-admins');

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();

        if ($actor->id === $adminUser->id) {
            return redirect()->route('admin.users.index')
                ->withErrors(['user' => 'You cannot deactivate your own active Super Administrator account.']);
        }

        $adminUser->update([
            'is_active' => ! $adminUser->is_active,
        ]);

        $logger->log($actor, 'admin.user_status_toggled', Admin::class, $adminUser->id, [
            'is_active' => $adminUser->is_active,
        ], $request);

        return redirect()->route('admin.users.index')
            ->with('status', "{$adminUser->name} is now ".($adminUser->is_active ? 'active' : 'inactive').'.');
    }
}
