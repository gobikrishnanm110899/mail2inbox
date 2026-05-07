<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_campaigns') && ! Schema::hasColumn('email_campaigns', 'from_address')) {
            Schema::table('email_campaigns', function (Blueprint $table): void {
                $table->string('from_address', 190)->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_campaigns') && Schema::hasColumn('email_campaigns', 'from_address')) {
            Schema::table('email_campaigns', function (Blueprint $table): void {
                $table->dropColumn('from_address');
            });
        }
    }
};
