<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('charges')) {
            return;
        }

        Schema::table('charges', function (Blueprint $table) {
            // URL pública customizada (domínio próprio em vez de ClientBase)
            if (! Schema::hasColumn('charges', 'public_checkout_url')) {
                $table->string('public_checkout_url')->nullable()->after('clientbase_checkout_url');
            }

            // Token público para acessar o checkout sem autenticação
            if (! Schema::hasColumn('charges', 'public_token')) {
                $table->string('public_token')->nullable()->unique()->after('public_checkout_url');
            }

            // Flag para usar checkout customizado em vez de ClientBase
            if (! Schema::hasColumn('charges', 'use_custom_checkout')) {
                $table->boolean('use_custom_checkout')->default(false)->after('public_token');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('charges')) {
            return;
        }

        Schema::table('charges', function (Blueprint $table) {
            $columns = [];
            foreach (['public_checkout_url', 'public_token', 'use_custom_checkout'] as $column) {
                if (Schema::hasColumn('charges', $column)) {
                    $columns[] = $column;
                }
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
