<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_lists', function (Blueprint $table) {
            $table->string('uploaded_file_name')->nullable()->after('name');
            $table->string('stored_file_path')->nullable()->after('uploaded_file_name');
            $table->unsignedInteger('total_count')->default(0)->after('stored_file_path');
            $table->unsignedInteger('valid_count')->default(0)->after('total_count');
            $table->unsignedInteger('invalid_count')->default(0)->after('valid_count');
            $table->timestamp('last_imported_at')->nullable()->after('invalid_count');
        });

        Schema::table('email_contacts', function (Blueprint $table) {
            $table->string('name')->nullable()->after('list_id');
            $table->string('status')->default('active')->after('email');
            $table->string('validation_message')->nullable()->after('status');
            $table->text('last_error')->nullable()->after('validation_message');
            $table->unsignedInteger('attempt_count')->default(0)->after('last_error');
            $table->timestamp('last_attempt_at')->nullable()->after('attempt_count');
            $table->timestamp('sent_at')->nullable()->after('last_attempt_at');
        });

        Schema::table('email_templates', function (Blueprint $table) {
            $table->string('from_name')->nullable()->after('body');
            $table->string('from_address')->nullable()->after('from_name');
            $table->string('reply_to_name')->nullable()->after('from_address');
            $table->string('reply_to_address')->nullable()->after('reply_to_name');
            $table->unsignedInteger('batch_size')->default(50)->after('reply_to_address');
        });

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->unsignedInteger('failed_count')->default(0)->after('sent');
            $table->unsignedInteger('invalid_count')->default(0)->after('failed_count');
            $table->unsignedInteger('batch_size')->default(50)->after('invalid_count');
            $table->timestamp('last_started_at')->nullable()->after('batch_size');
            $table->timestamp('last_finished_at')->nullable()->after('last_started_at');
        });

        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('driver')->default('log');
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();

            $table->unique('client_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->dropColumn([
                'failed_count',
                'invalid_count',
                'batch_size',
                'last_started_at',
                'last_finished_at',
            ]);
        });

        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn([
                'from_name',
                'from_address',
                'reply_to_name',
                'reply_to_address',
                'batch_size',
            ]);
        });

        Schema::table('email_contacts', function (Blueprint $table) {
            $table->dropColumn([
                'name',
                'status',
                'validation_message',
                'last_error',
                'attempt_count',
                'last_attempt_at',
                'sent_at',
            ]);
        });

        Schema::table('email_lists', function (Blueprint $table) {
            $table->dropColumn([
                'uploaded_file_name',
                'stored_file_path',
                'total_count',
                'valid_count',
                'invalid_count',
                'last_imported_at',
            ]);
        });
    }
};
