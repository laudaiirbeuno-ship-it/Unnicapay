<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

/**
 * Associa um utilizador comerciante a um administrador de revenda (`admin_revenda_user_id`).
 */
class UserVincularRevendaComercianteCommand extends Command
{
    protected $signature = 'user:vincular-revenda
        {comerciante : ID do utilizador com papel COMERCIANTE}
        {revenda : ID do utilizador com papel ADMIN_REVENDA}';

    protected $description = 'Define admin_revenda_user_id no comerciante (rede do revendedor).';

    public function handle(): int
    {
        $cid = (int) $this->argument('comerciante');
        $rid = (int) $this->argument('revenda');

        $comerciante = User::query()->with('role')->find($cid);
        $revenda = User::query()->with('role')->find($rid);

        if ($comerciante === null || ! $comerciante->hasRole(Role::COMERCIANTE) || $comerciante->managed_by_user_id !== null) {
            $this->error('O utilizador #'.$cid.' não é uma conta de comerciante de painel válida.');

            return self::FAILURE;
        }

        if ($revenda === null || ! $revenda->hasRole(Role::ADMIN_REVENDA)) {
            $this->error('O utilizador #'.$rid.' não tem papel ADMIN_REVENDA.');

            return self::FAILURE;
        }

        if ($cid === $rid) {
            $this->error('Comerciante e revenda devem ser utilizadores distintos.');

            return self::FAILURE;
        }

        $comerciante->forceFill(['admin_revenda_user_id' => $rid])->save();

        AuditLogger::log('user.admin_revenda_vinculado', $comerciante, [
            'admin_revenda_user_id' => $rid,
        ]);

        $this->info('Comerciante #'.$cid.' vinculado ao admin revenda #'.$rid.'.');

        return self::SUCCESS;
    }
}
