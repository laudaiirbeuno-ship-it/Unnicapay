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
            if (! Schema::hasColumn('users', 'allow_payment_cliente_escolhe')) {
                $table->boolean('allow_payment_cliente_escolhe')->default(true);
            }
            if (! Schema::hasColumn('users', 'allow_payment_bolepix')) {
                $table->boolean('allow_payment_bolepix')->default(false);
            }

            if (! Schema::hasColumn('users', 'allow_charge_type_unica')) {
                $table->boolean('allow_charge_type_unica')->default(true);
            }
            if (! Schema::hasColumn('users', 'allow_charge_type_recorrente')) {
                $table->boolean('allow_charge_type_recorrente')->default(true);
            }
            if (! Schema::hasColumn('users', 'allow_charge_type_parcelamento')) {
                $table->boolean('allow_charge_type_parcelamento')->default(true);
            }
            if (! Schema::hasColumn('users', 'allow_charge_type_carne')) {
                $table->boolean('allow_charge_type_carne')->default(true);
            }
            if (! Schema::hasColumn('users', 'allow_charge_type_link_pagamento')) {
                $table->boolean('allow_charge_type_link_pagamento')->default(true);
            }
            if (! Schema::hasColumn('users', 'allow_charge_type_crediario')) {
                $table->boolean('allow_charge_type_crediario')->default(true);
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
                'allow_payment_cliente_escolhe',
                'allow_payment_bolepix',
                'allow_charge_type_unica',
                'allow_charge_type_recorrente',
                'allow_charge_type_parcelamento',
                'allow_charge_type_carne',
                'allow_charge_type_link_pagamento',
                'allow_charge_type_crediario',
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
