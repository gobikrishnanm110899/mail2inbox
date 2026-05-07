<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lists', function (Blueprint $table): void {
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('contacts', function (Blueprint $table): void {
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('imports', function (Blueprint $table): void {
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('email_templates', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('email_campaigns', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('mail_settings', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('admin_smtp_credentials', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        Schema::table('unsubscribe_logs', function (Blueprint $table): void {
            $table->dropForeign(['company_id']);
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lists', function (Blueprint $table): void {
            $table->dropForeign(['company_id']);
            $table->foreign('company_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('contacts', function (Blueprint $table): void {
            $table->dropForeign(['company_id']);
            $table->foreign('company_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('imports', function (Blueprint $table): void {
            $table->dropForeign(['company_id']);
            $table->foreign('company_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('email_templates', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('email_campaigns', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('mail_settings', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('admin_smtp_credentials', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();
        });

        Schema::table('unsubscribe_logs', function (Blueprint $table): void {
            $table->dropForeign(['company_id']);
            $table->foreign('company_id')->references('id')->on('clients')->cascadeOnDelete();
        });
    }
};
