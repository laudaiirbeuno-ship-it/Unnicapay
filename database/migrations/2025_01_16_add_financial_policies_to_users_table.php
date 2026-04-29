<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Negativação SERASA
            if (! Schema::hasColumn('users', 'enable_negativacao_serasa')) {
                $table->boolean('enable_negativacao_serasa')->default(false);
            }
            if (! Schema::hasColumn('users', 'dias_negativacao_serasa')) {
                $table->integer('dias_negativacao_serasa')->default(30);
            }

            // Juros de Mora (percentual ao mês)
            if (! Schema::hasColumn('users', 'juros_mora_percentual')) {
                $table->decimal('juros_mora_percentual', 5, 2)->default(0);
            }

            // Multa por Atraso (percentual sobre valor original)
            if (! Schema::hasColumn('users', 'multa_atraso_percentual')) {
                $table->decimal('multa_atraso_percentual', 5, 2)->default(0);
            }

            // Desconto por Pagamento em Dia (percentual de desconto)
            if (! Schema::hasColumn('users', 'desconto_pagamento_dia_percentual')) {
                $table->decimal('desconto_pagamento_dia_percentual', 5, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $columns = [];
            foreach ([
                'enable_negativacao_serasa',
                'dias_negativacao_serasa',
                'juros_mora_percentual',
                'multa_atraso_percentual',
                'desconto_pagamento_dia_percentual',
            ] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $columns[] = $column;
                }
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
