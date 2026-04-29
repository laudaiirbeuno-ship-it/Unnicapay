<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            if (!Schema::hasColumn('charges', 'title')) {
                $table->string('title')->nullable()->after('category');
            }
            if (!Schema::hasColumn('charges', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            if (!Schema::hasColumn('charges', 'billing_description')) {
                $table->string('billing_description')->nullable()->after('description');
            }
            if (!Schema::hasColumn('charges', 'message')) {
                $table->text('message')->nullable()->after('billing_description');
            }
            if (!Schema::hasColumn('charges', 'custom_output_url')) {
                $table->string('custom_output_url')->nullable()->after('message');
            }
            if (!Schema::hasColumn('charges', 'quantity')) {
                $table->integer('quantity')->default(1)->after('custom_output_url');
            }
            if (!Schema::hasColumn('charges', 'enable_customer_select_quantity')) {
                $table->boolean('enable_customer_select_quantity')->default(false)->after('quantity');
            }
            if (!Schema::hasColumn('charges', 'quantity_default')) {
                $table->integer('quantity_default')->default(1)->after('enable_customer_select_quantity');
            }
            if (!Schema::hasColumn('charges', 'tags')) {
                $table->string('tags')->nullable()->after('quantity_default');
            }
            if (!Schema::hasColumn('charges', 'subdomain')) {
                $table->string('subdomain')->nullable()->after('tags');
            }
            if (!Schema::hasColumn('charges', 'cupom')) {
                $table->string('cupom')->nullable()->after('subdomain');
            }
            if (!Schema::hasColumn('charges', 'bonus_policy')) {
                $table->string('bonus_policy', 32)->default('no_bonus')->after('cupom');
            }
            if (!Schema::hasColumn('charges', 'nfse_policy')) {
                $table->string('nfse_policy', 32)->default('no_nfse')->after('bonus_policy');
            }
            if (!Schema::hasColumn('charges', 'limit_days_for_payment')) {
                $table->integer('limit_days_for_payment')->nullable()->after('nfse_policy');
            }
            if (!Schema::hasColumn('charges', 'due_day')) {
                $table->integer('due_day')->nullable()->after('limit_days_for_payment');
            }
            if (!Schema::hasColumn('charges', 'due_type')) {
                $table->string('due_type', 64)->nullable()->after('due_day');
            }
            if (!Schema::hasColumn('charges', 'prorated_charge')) {
                $table->boolean('prorated_charge')->default(false)->after('due_type');
            }
            if (!Schema::hasColumn('charges', 'first_amount')) {
                $table->decimal('first_amount', 12, 2)->nullable()->after('amount');
            }
            if (!Schema::hasColumn('charges', 'open_count')) {
                $table->unsignedInteger('open_count')->default(0)->after('description');
            }
            if (!Schema::hasColumn('charges', 'send_customer_welcome')) {
                $table->boolean('send_customer_welcome')->default(false)->after('open_count');
            }
            if (!Schema::hasColumn('charges', 'interest_policy')) {
                $table->string('interest_policy', 32)->nullable()->after('send_customer_welcome');
            }
            if (!Schema::hasColumn('charges', 'discount_policy')) {
                $table->string('discount_policy', 32)->nullable()->after('interest_policy');
            }
            if (!Schema::hasColumn('charges', 'charge_kind')) {
                $table->string('charge_kind', 32)->default('unica')->after('payment_method');
            }
            if (!Schema::hasColumn('charges', 'recurrence_frequency')) {
                $table->string('recurrence_frequency', 32)->nullable()->after('charge_kind');
            }
            if (!Schema::hasColumn('charges', 'recurrence_total_cycles')) {
                $table->unsignedSmallInteger('recurrence_total_cycles')->nullable()->after('recurrence_frequency');
            }
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn([
                'title',
                'description',
                'billing_description',
                'message',
                'custom_output_url',
                'quantity',
                'enable_customer_select_quantity',
                'quantity_default',
                'tags',
                'subdomain',
                'cupom',
                'bonus_policy',
                'nfse_policy',
                'limit_days_for_payment',
                'due_day',
                'due_type',
                'prorated_charge',
                'first_amount',
                'open_count',
                'send_customer_welcome',
                'interest_policy',
                'discount_policy',
                'charge_kind',
                'recurrence_frequency',
                'recurrence_total_cycles',
            ]);
        });
    }
};
