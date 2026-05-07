<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brand_from_emails', function (Blueprint $table): void {
            $table->string('verification_token', 64)->nullable()->unique()->after('is_approved');
            $table->timestamp('email_verified_at')->nullable()->after('verification_token');
            $table->timestamp('verification_sent_at')->nullable()->after('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('brand_from_emails', function (Blueprint $table): void {
            $table->dropColumn(['verification_token', 'email_verified_at', 'verification_sent_at']);
        });
    }
};
