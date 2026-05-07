<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_smtp_credentials', function (Blueprint $table): void {
            $table->string('imap_host', 190)->nullable()->after('encryption');
            $table->unsignedSmallInteger('imap_port')->nullable()->after('imap_host');
            $table->string('imap_encryption', 10)->nullable()->after('imap_port');
            $table->string('imap_username', 190)->nullable()->after('imap_encryption');
            $table->text('imap_password')->nullable()->after('imap_username');
            $table->string('imap_folder', 190)->default('INBOX')->after('imap_password');
            $table->boolean('imap_enabled')->default(false)->after('imap_folder');
        });

        Schema::table('email_logs', function (Blueprint $table): void {
            $table->string('bounce_type', 30)->nullable()->after('response');
            $table->text('bounce_reason')->nullable()->after('bounce_type');
            $table->text('diagnostic_code')->nullable()->after('bounce_reason');
            $table->string('final_recipient')->nullable()->after('diagnostic_code');
            $table->timestamp('bounce_detected_at')->nullable()->after('final_recipient');
            $table->index(['status', 'bounce_detected_at']);
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table): void {
            $table->dropIndex(['status', 'bounce_detected_at']);
            $table->dropColumn(['bounce_type', 'bounce_reason', 'diagnostic_code', 'final_recipient', 'bounce_detected_at']);
        });

        Schema::table('admin_smtp_credentials', function (Blueprint $table): void {
            $table->dropColumn(['imap_host', 'imap_port', 'imap_encryption', 'imap_username', 'imap_password', 'imap_folder', 'imap_enabled']);
        });
    }
};
