<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_campaigns') && ! Schema::hasColumn('email_campaigns', 'credits_deducted_count')) {
            Schema::table('email_campaigns', function (Blueprint $table): void {
                $table->unsignedInteger('credits_deducted_count')->default(0)->after('sent');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_campaigns') && Schema::hasColumn('email_campaigns', 'credits_deducted_count')) {
            Schema::table('email_campaigns', function (Blueprint $table): void {
                $table->dropColumn('credits_deducted_count');
            });
        }
    }
};
