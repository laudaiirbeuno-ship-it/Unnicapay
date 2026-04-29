<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('roles')->where('name', 'CLIENTE_FINAL')->exists()) {
            return;
        }

        $now = now();
        DB::table('roles')->insert([
            'name' => 'CLIENTE_FINAL',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('roles')->where('name', 'CLIENTE_FINAL')->delete();
    }
};
