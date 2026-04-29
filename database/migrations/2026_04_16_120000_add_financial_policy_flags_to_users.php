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
            if (! Schema::hasColumn('users', 'enable_juros_mora')) {
                $table->boolean('enable_juros_mora')->default(true);
            }
            if (! Schema::hasColumn('users', 'enable_multa_atraso')) {
                $table->boolean('enable_multa_atraso')->default(true);
            }
            if (! Schema::hasColumn('users', 'enable_desconto_pagamento_dia')) {
                $table->boolean('enable_desconto_pagamento_dia')->default(false);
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
                'enable_juros_mora',
                'enable_multa_atraso',
                'enable_desconto_pagamento_dia',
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
