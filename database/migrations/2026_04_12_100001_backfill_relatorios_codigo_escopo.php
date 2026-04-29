<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('relatorios')->whereNull('codigo_tipo')->update([
            'codigo_tipo' => 'resumo_financeiro',
            'escopo' => 'todos_clientes',
        ]);

        DB::table('relatorios')->whereNull('rotulo_escopo')->update([
            'rotulo_escopo' => 'Todos os clientes (legado)',
        ]);
    }

    public function down(): void
    {
        // irreversible data backfill
    }
};
