<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $blueprint) {
            if (!Schema::hasColumn('users', 'documentation_status')) {
                $blueprint->string('documentation_status')->nullable()->after('documentation_submitted_at');
            }
            if (!Schema::hasColumn('users', 'documentation_rejection_reason')) {
                $blueprint->string('documentation_rejection_reason')->nullable()->after('documentation_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $blueprint) {
            $blueprint->dropColumn(['documentation_status', 'documentation_rejection_reason']);
        });
    }
};
