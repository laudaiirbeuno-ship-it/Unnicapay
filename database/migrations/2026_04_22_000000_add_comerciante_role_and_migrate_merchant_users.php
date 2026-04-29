<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Contas do painel (registo público / Google) passam a usar o papel COMERCIANTE.
     * Utilizadores com papel CLIENTE sem gestor (managed_by_user_id) eram comerciantes na lógica antiga.
     */
    public function up(): void
    {
        if (! DB::table('roles')->where('name', 'COMERCIANTE')->exists()) {
            $now = now();
            DB::table('roles')->insert([
                'name' => 'COMERCIANTE',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $comercianteId = DB::table('roles')->where('name', 'COMERCIANTE')->value('id');
        $clienteId = DB::table('roles')->where('name', 'CLIENTE')->value('id');

        if ($comercianteId !== null && $clienteId !== null) {
            DB::table('users')
                ->where('role_id', $clienteId)
                ->whereNull('managed_by_user_id')
                ->update(['role_id' => $comercianteId]);
        }
    }

    public function down(): void
    {
        $comercianteId = DB::table('roles')->where('name', 'COMERCIANTE')->value('id');
        $clienteId = DB::table('roles')->where('name', 'CLIENTE')->value('id');

        if ($comercianteId !== null && $clienteId !== null) {
            DB::table('users')
                ->where('role_id', $comercianteId)
                ->whereNull('managed_by_user_id')
                ->update(['role_id' => $clienteId]);
        }

        DB::table('roles')->where('name', 'COMERCIANTE')->delete();
    }
};
