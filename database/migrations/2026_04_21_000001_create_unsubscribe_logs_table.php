<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contacts')) {
            Schema::table('contacts', function (Blueprint $table): void {
                if (! Schema::hasColumn('contacts', 'status')) {
                    $table->string('status')->default('active')->after('extra_data')->index();
                }

                if (! Schema::hasColumn('contacts', 'unsubscribed_at')) {
                    $table->timestamp('unsubscribed_at')->nullable()->after('status')->index();
                }
            });
        }

        if (! Schema::hasTable('unsubscribe_logs')) {
            Schema::create('unsubscribe_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('template_id')->nullable();
                $table->string('email');
                $table->string('status')->default('unsubscribed');
                $table->unsignedInteger('removed_lists_count')->default(0);
                $table->timestamp('unsubscribed_at')->nullable();
                $table->string('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'email'], 'unsubscribe_logs_company_email_unique');
                $table->index(['company_id', 'unsubscribed_at'], 'unsubscribe_logs_company_unsubscribed_idx');
                $table->foreign('company_id')->references('id')->on('clients')->cascadeOnDelete();
                $table->foreign('template_id')->references('id')->on('email_templates')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('unsubscribe_logs');

        if (Schema::hasTable('contacts')) {
            Schema::table('contacts', function (Blueprint $table): void {
                if (Schema::hasColumn('contacts', 'unsubscribed_at')) {
                    $table->dropColumn('unsubscribed_at');
                }

                if (Schema::hasColumn('contacts', 'status')) {
                    $table->dropColumn('status');
                }
            });
        }
    }
};
