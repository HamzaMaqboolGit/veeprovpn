<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VeeproAdminCreate extends Command
{
    protected $signature = 'veepro:admin-create {email?} {--name=}';
    protected $description = 'Create or update one VEEPRO SUPER_ADMIN account without exposing the password in shell history.';

    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->argument('email') ?: $this->ask('Administrator email'))));
        $name = trim((string) ($this->option('name') ?: $this->ask('Administrator name', 'Administrator')));
        $password = $this->secret('Administrator password (12+ characters)');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 12) { $this->error('Provide a valid email and a password of at least 12 characters.'); return self::INVALID; }
        $existingRole = DB::table('Role')->where('name', 'SUPER_ADMIN')->first(['id']);
        $roleId = (string) ($existingRole?->id ?: Str::random(25));
        if (! $existingRole) DB::table('Role')->insert(['id' => $roleId, 'name' => 'SUPER_ADMIN']);
        $user = User::query()->where('email', $email)->first();
        if ($user) $user->forceFill(['name' => $name, 'passwordHash' => Hash::make($password), 'emailVerifiedAt' => now(), 'updatedAt' => now()])->save();
        else $user = User::query()->create(['id' => Str::random(25), 'email' => $email, 'name' => $name, 'passwordHash' => Hash::make($password), 'emailVerifiedAt' => now(), 'createdAt' => now(), 'updatedAt' => now()]);
        DB::table('UserRole')->upsert([['userId' => $user->id, 'roleId' => $roleId]], ['userId', 'roleId'], []);
        $this->info("Administrator ready: {$email}");
        return self::SUCCESS;
    }
}
