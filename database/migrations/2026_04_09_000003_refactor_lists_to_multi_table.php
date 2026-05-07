<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_campaigns')) {
            Schema::table('email_campaigns', function (Blueprint $table) {
                if (Schema::hasColumn('email_campaigns', 'list_id')) {
                    $table->dropForeign(['list_id']);
                }
            });
        }

        Schema::dropIfExists('email_contact_list');
        Schema::dropIfExists('email_company_contacts');
        Schema::dropIfExists('email_contacts');
        Schema::dropIfExists('email_lists');

        if (! Schema::hasTable('imports')) {
            Schema::create('imports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('name')->nullable();
                $table->string('uploaded_file_name')->nullable();
                $table->string('stored_file_path')->nullable();
                $table->unsignedInteger('total_count')->default(0);
                $table->unsignedInteger('valid_count')->default(0);
                $table->unsignedInteger('invalid_count')->default(0);
                $table->timestamp('last_imported_at')->nullable();
                $table->timestamps();

                $table->index('company_id', 'idx_imports_company');
            });
        }

        if (! Schema::hasTable('import_rows')) {
            Schema::create('import_rows', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('import_id');
                $table->json('raw_data')->nullable();
                $table->boolean('is_processed')->default(false);
                $table->timestamps();

                $table->index('import_id', 'idx_import_rows_import');
                $table->foreign('import_id', 'fk_import_rows_import')->references('id')->on('imports')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('contacts')) {
            Schema::create('contacts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->json('extra_data')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'email'], 'unique_email_per_company');
                $table->index('company_id', 'idx_contacts_company');
            });
        }

        if (! Schema::hasTable('lists')) {
            Schema::create('lists', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('name');
                $table->timestamps();

                $table->index('company_id', 'idx_lists_company');
            });
        }

        if (! Schema::hasTable('contact_list')) {
            Schema::create('contact_list', function (Blueprint $table) {
                $table->unsignedBigInteger('contact_id');
                $table->unsignedBigInteger('list_id');
                $table->primary(['contact_id', 'list_id']);

                $table->index('contact_id', 'idx_cl_contact');
                $table->index('list_id', 'idx_cl_list');
                $table->foreign('contact_id', 'fk_cl_contact')->references('id')->on('contacts')->cascadeOnDelete();
                $table->foreign('list_id', 'fk_cl_list')->references('id')->on('lists')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('email_campaigns')) {
            Schema::table('email_campaigns', function (Blueprint $table) {
                if (Schema::hasColumn('email_campaigns', 'list_id')) {
                    $table->foreign('list_id')->references('id')->on('lists')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_campaigns')) {
            Schema::table('email_campaigns', function (Blueprint $table) {
                if (Schema::hasColumn('email_campaigns', 'list_id')) {
                    $table->dropForeign(['list_id']);
                }
            });
        }

        Schema::dropIfExists('contact_list');
        Schema::dropIfExists('lists');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('imports');

        Schema::create('email_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('email_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('list_id')->constrained('email_lists')->cascadeOnDelete();
            $table->string('email');
            $table->timestamps();

            $table->unique(['list_id', 'email']);
        });

        if (Schema::hasTable('email_campaigns')) {
            Schema::table('email_campaigns', function (Blueprint $table) {
                if (Schema::hasColumn('email_campaigns', 'list_id')) {
                    $table->foreign('list_id')->references('id')->on('email_lists')->nullOnDelete();
                }
            });
        }
    }
};
