<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->where('name', 'ADMIN')->update(['name' => 'ADMIN_REVENDA', 'updated_at' => now()]);

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('admin_revenda_user_id')
                ->nullable()
                ->after('managed_by_user_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['permission_id', 'role_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['auditable_type', 'auditable_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['admin_revenda_user_id']);
            $table->dropColumn('admin_revenda_user_id');
        });

        DB::table('roles')->where('name', 'ADMIN_REVENDA')->update(['name' => 'ADMIN', 'updated_at' => now()]);
    }
};
