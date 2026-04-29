<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('managed_by_user_id')
                ->nullable()
                ->after('role_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('portal_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->unique('portal_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropForeign(['portal_user_id']);
            $table->dropColumn('portal_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['managed_by_user_id']);
            $table->dropColumn('managed_by_user_id');
        });
    }
};
