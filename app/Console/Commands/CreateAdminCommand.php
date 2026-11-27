<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create
                            {--name= : Full name of the administrator}
                            {--email= : Email address}
                            {--password= : Password (min 10 chars, mixed case + numbers)}
                            {--super : Grant Super Administrator role}';

    protected $description = 'Create an administrator account without storing credentials in source control';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Full name');
        $email = Str::lower((string) ($this->option('email') ?: $this->ask('Email address')));
        $password = $this->option('password') ?: $this->secret('Password (min 10 chars, mixed case + numbers)');
        $isSuper = (bool) $this->option('super') || (! $this->option('email') && $this->confirm('Make Super Administrator?', true));

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', Password::min(10)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = Admin::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $isSuper ? AdminRole::SuperAdmin : AdminRole::Admin,
            'is_active' => true,
        ]);

        $this->info("{$admin->role->label()} created: {$admin->email}");

        return self::SUCCESS;
    }
}
