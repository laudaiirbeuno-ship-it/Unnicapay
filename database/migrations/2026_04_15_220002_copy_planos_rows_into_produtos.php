<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planos') || ! Schema::hasTable('produtos')) {
            return;
        }

        if (DB::table('produtos')->exists()) {
            return;
        }

        DB::statement(
            'INSERT INTO produtos (user_id, nome, description, sku, tipo, valor, status, clientbase_product_uuid, created_at, updated_at)
             SELECT user_id, nome, description, sku, tipo, valor, status, clientbase_product_uuid, created_at, updated_at
             FROM planos'
        );
    }

    public function down(): void
    {
        // Reversão de dados não é segura após uso em produção; esvaziar manualmente se necessário.
    }
};
