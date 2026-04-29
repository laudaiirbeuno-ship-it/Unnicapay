<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relatorios', function (Blueprint $table) {
            $table->string('codigo_tipo', 64)->nullable()->after('tipo_relatorio');
            $table->string('escopo', 32)->default('todos_clientes')->after('codigo_tipo');
            $table->foreignId('client_id')->nullable()->after('escopo')->constrained('clients')->nullOnDelete();
            $table->json('client_ids_grupo')->nullable()->after('client_id');
            $table->string('rotulo_escopo', 255)->nullable()->after('client_ids_grupo');
            $table->unsignedInteger('total_cobrancas')->default(0)->after('taxa_inadimplencia');
            $table->unsignedInteger('cobrancas_pagas_quantidade')->default(0)->after('total_cobrancas');
            $table->unsignedInteger('cobrancas_aberto_quantidade')->default(0)->after('cobrancas_pagas_quantidade');
            $table->decimal('valor_em_aberto', 14, 2)->default(0)->after('cobrancas_aberto_quantidade');
            $table->decimal('ticket_medio_periodo', 12, 2)->default(0)->after('valor_em_aberto');
            $table->decimal('percentual_adimplencia', 5, 2)->default(0)->after('ticket_medio_periodo');

            $table->index(['user_id', 'escopo']);
        });
    }

    public function down(): void
    {
        Schema::table('relatorios', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'escopo']);
            $table->dropForeign(['client_id']);
            $table->dropColumn([
                'codigo_tipo',
                'escopo',
                'client_id',
                'client_ids_grupo',
                'rotulo_escopo',
                'total_cobrancas',
                'cobrancas_pagas_quantidade',
                'cobrancas_aberto_quantidade',
                'valor_em_aberto',
                'ticket_medio_periodo',
                'percentual_adimplencia',
            ]);
        });
    }
};
