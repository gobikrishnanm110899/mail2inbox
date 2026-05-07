<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->index(['client_id', 'status', 'created_at'], 'email_campaigns_client_status_created_idx');
            $table->index(['client_id', 'status', 'last_finished_at'], 'email_campaigns_client_status_finished_idx');
        });

        Schema::table('email_logs', function (Blueprint $table) {
            $table->index(['campaign_id', 'status', 'id'], 'email_logs_campaign_status_id_idx');
            $table->index(['campaign_id', 'status', 'sent_at'], 'email_logs_campaign_status_sent_idx');
            $table->index(['campaign_id', 'status', 'last_attempt_at'], 'email_logs_campaign_status_attempt_idx');
            $table->index(['campaign_id', 'queued_at'], 'email_logs_campaign_queued_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropIndex('email_logs_campaign_status_id_idx');
            $table->dropIndex('email_logs_campaign_status_sent_idx');
            $table->dropIndex('email_logs_campaign_status_attempt_idx');
            $table->dropIndex('email_logs_campaign_queued_at_idx');
        });

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->dropIndex('email_campaigns_client_status_created_idx');
            $table->dropIndex('email_campaigns_client_status_finished_idx');
        });
    }
};
