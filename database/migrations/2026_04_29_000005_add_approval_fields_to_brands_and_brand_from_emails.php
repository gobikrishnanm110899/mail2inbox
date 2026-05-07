<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('brands') && ! Schema::hasColumn('brands', 'is_approved')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->boolean('is_approved')->default(false)->after('status');
            });
        }

        if (Schema::hasTable('brand_from_emails') && ! Schema::hasColumn('brand_from_emails', 'is_approved')) {
            Schema::table('brand_from_emails', function (Blueprint $table): void {
                $table->boolean('is_approved')->default(false)->after('from_address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('brand_from_emails') && Schema::hasColumn('brand_from_emails', 'is_approved')) {
            Schema::table('brand_from_emails', function (Blueprint $table): void {
                $table->dropColumn('is_approved');
            });
        }

        if (Schema::hasTable('brands') && Schema::hasColumn('brands', 'is_approved')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->dropColumn('is_approved');
            });
        }
    }
};
