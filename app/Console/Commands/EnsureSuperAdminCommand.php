<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class EnsureSuperAdminCommand extends Command
{
    protected $signature = 'user:ensure-superadmin
                            {email : E-mail do utilizador}
                            {--password= : Palavra-passe (ou defina SUPERADMIN_BOOTSTRAP_PASSWORD no .env)}';

    protected $description = 'Cria ou atualiza um utilizador com papel SUPERADMIN.';

    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));
        $password = (string) ($this->option('password') ?: env('SUPERADMIN_BOOTSTRAP_PASSWORD', ''));

        if ($password === '') {
            $this->error('Passe --password=... ou defina SUPERADMIN_BOOTSTRAP_PASSWORD no .env.');

            return self::FAILURE;
        }

        $roleId = Role::query()->where('name', Role::SUPERADMIN)->value('id');
        if ($roleId === null) {
            $this->error('Papel SUPERADMIN não existe. Execute migrações e seeders (roles).');

            return self::FAILURE;
        }

        $existingName = User::query()->where('email', $email)->value('name');
        $local = explode('@', $email, 2)[0] ?? 'Admin';
        $name = $existingName ?: ucwords(str_replace(['.', '_'], ' ', $local));

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role_id' => $roleId,
                'email_verified_at' => now(),
                'documentation_submitted_at' => now(),
            ]
        );

        $this->info("Superadmin garantido: {$email}");

        return self::SUCCESS;
    }
}
