<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->string('contact_name')->nullable()->after('email');
            $table->unsignedInteger('attempt_count')->default(0)->after('response');
            $table->timestamp('last_attempt_at')->nullable()->after('attempt_count');
            $table->timestamp('sent_at')->nullable()->after('last_attempt_at');
            $table->timestamp('queued_at')->nullable()->after('sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropColumn([
                'contact_name',
                'attempt_count',
                'last_attempt_at',
                'sent_at',
                'queued_at',
            ]);
        });
    }
};