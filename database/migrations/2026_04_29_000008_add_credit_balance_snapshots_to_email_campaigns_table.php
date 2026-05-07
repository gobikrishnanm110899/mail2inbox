<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_campaigns')) {
            Schema::table('email_campaigns', function (Blueprint $table): void {
                if (! Schema::hasColumn('email_campaigns', 'credit_balance_before')) {
                    $table->unsignedInteger('credit_balance_before')->nullable()->after('credits_deducted_count');
                }

                if (! Schema::hasColumn('email_campaigns', 'credit_balance_after')) {
                    $table->unsignedInteger('credit_balance_after')->nullable()->after('credit_balance_before');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_campaigns')) {
            Schema::table('email_campaigns', function (Blueprint $table): void {
                if (Schema::hasColumn('email_campaigns', 'credit_balance_after')) {
                    $table->dropColumn('credit_balance_after');
                }

                if (Schema::hasColumn('email_campaigns', 'credit_balance_before')) {
                    $table->dropColumn('credit_balance_before');
                }
            });
        }
    }
};
