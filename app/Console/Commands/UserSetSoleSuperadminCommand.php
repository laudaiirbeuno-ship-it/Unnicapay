<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class UserSetSoleSuperadminCommand extends Command
{
    protected $signature = 'user:set-sole-superadmin
                            {email : E-mail que ficará como único SUPERADMIN}
                            {password : Palavra-passe em texto claro}';

    protected $description = 'Define um utilizador como único superadmin: os outros com papel SUPERADMIN passam a COMERCIANTE.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $password = (string) $this->argument('password');

        if ($password === '') {
            $this->error('A palavra-passe não pode ser vazia.');

            return self::FAILURE;
        }

        $superRoleId = Role::query()->where('name', Role::SUPERADMIN)->value('id');
        if ($superRoleId === null) {
            $this->error('Papel SUPERADMIN não existe. Execute as migrações.');

            return self::FAILURE;
        }

        $comercianteRoleId = Role::query()->where('name', Role::COMERCIANTE)->value('id');
        if ($comercianteRoleId === null) {
            $this->error('Papel COMERCIANTE não existe. Execute as migrações.');

            return self::FAILURE;
        }

        $demoted = User::query()
            ->where('role_id', $superRoleId)
            ->where('email', '!=', $email)
            ->update(['role_id' => $comercianteRoleId]);

        $existingName = User::query()->where('email', $email)->value('name');
        $local = explode('@', $email, 2)[0] ?? 'Admin';
        $name = $existingName ?: ucwords(str_replace(['.', '_'], ' ', $local));

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role_id' => $superRoleId,
                'email_verified_at' => now(),
                'documentation_submitted_at' => now(),
            ]
        );

        $this->info("Superadmin único: {$email}");
        if ($demoted > 0) {
            $this->info("Rebaixados {$demoted} utilizador(es) de SUPERADMIN para COMERCIANTE.");
        }

        return self::SUCCESS;
    }
}
