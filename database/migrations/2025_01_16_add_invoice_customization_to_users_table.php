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
            // Cor customizada para as faturas
            if (! Schema::hasColumn('users', 'invoice_accent_color')) {
                $table->string('invoice_accent_color')->nullable();
            }

            // Mensagem personalizada no rodapé da fatura
            if (! Schema::hasColumn('users', 'invoice_footer_message')) {
                $table->text('invoice_footer_message')->nullable();
            }

            // Controle de visibilidade de conteúdo
            if (! Schema::hasColumn('users', 'invoice_show_payer_details')) {
                $table->boolean('invoice_show_payer_details')->default(true);
            }
            if (! Schema::hasColumn('users', 'invoice_show_dates')) {
                $table->boolean('invoice_show_dates')->default(true);
            }
            if (! Schema::hasColumn('users', 'invoice_show_payment_methods')) {
                $table->boolean('invoice_show_payment_methods')->default(true);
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
                'invoice_accent_color',
                'invoice_footer_message',
                'invoice_show_payer_details',
                'invoice_show_dates',
                'invoice_show_payment_methods',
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
