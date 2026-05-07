<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('mail_settings', 'domain_name')) {
                $table->string('domain_name', 190)->nullable()->after('from_name');
            }
            if (! Schema::hasColumn('mail_settings', 'active_smtp_credential_id')) {
                $table->foreignId('active_smtp_credential_id')
                    ->nullable()
                    ->after('domain_name')
                    ->constrained('admin_smtp_credentials')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_smtp_credential_id');
            $table->dropColumn('domain_name');
        });
    }
};
