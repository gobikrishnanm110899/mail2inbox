<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && ! Schema::hasTable('branches')) {
            Schema::rename('companies', 'branches');
        }

        Schema::table('clients', function (Blueprint $table): void {
            if (! Schema::hasColumn('clients', 'phone') && ! Schema::hasColumn('clients', 'account_phone')) {
                $table->string('phone', 40)->nullable()->after('email');
            }

            if (Schema::hasColumn('clients', 'account_phone') && ! Schema::hasColumn('clients', 'phone')) {
                $table->renameColumn('account_phone', 'phone');
            }

            if (! Schema::hasColumn('clients', 'address') && ! Schema::hasColumn('clients', 'account_address')) {
                $table->text('address')->nullable()->after('phone');
            }

            if (Schema::hasColumn('clients', 'account_address') && ! Schema::hasColumn('clients', 'address')) {
                $table->renameColumn('account_address', 'address');
            }

            if (! Schema::hasColumn('clients', 'gst_number') && ! Schema::hasColumn('clients', 'account_gst_number')) {
                $table->string('gst_number', 40)->nullable()->after('address');
            }

            if (Schema::hasColumn('clients', 'account_gst_number') && ! Schema::hasColumn('clients', 'gst_number')) {
                $table->renameColumn('account_gst_number', 'gst_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            if (Schema::hasColumn('clients', 'phone') && ! Schema::hasColumn('clients', 'account_phone')) {
                $table->renameColumn('phone', 'account_phone');
            }

            if (Schema::hasColumn('clients', 'address') && ! Schema::hasColumn('clients', 'account_address')) {
                $table->renameColumn('address', 'account_address');
            }

            if (Schema::hasColumn('clients', 'gst_number') && ! Schema::hasColumn('clients', 'account_gst_number')) {
                $table->renameColumn('gst_number', 'account_gst_number');
            }
        });

        if (Schema::hasTable('branches') && ! Schema::hasTable('companies')) {
            Schema::rename('branches', 'companies');
        }
    }
};
