<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UserSetPasswordCommand extends Command
{
    protected $signature = 'user:set-password
                            {email : E-mail do utilizador}
                            {password : Nova palavra-passe em texto claro}';

    protected $description = 'Define a palavra-passe de um utilizador existente (útil se o login falhar).';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $password = (string) $this->argument('password');

        if ($password === '') {
            $this->error('A palavra-passe não pode ser vazia.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            $this->error("Nenhum utilizador com o e-mail «{$email}». Verifique a base de dados (DB_* no .env) e execute os seeders se for uma instalação nova.");

            return self::FAILURE;
        }

        $user->forceFill(['password' => $password])->save();

        $this->info("Palavra-passe atualizada para: {$email}");

        return self::SUCCESS;
    }
}
