<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $missingListColumns = array_values(array_filter([
            'source_type' => ! Schema::hasColumn('email_lists', 'source_type'),
            'column_schema' => ! Schema::hasColumn('email_lists', 'column_schema'),
            'raw_headers' => ! Schema::hasColumn('email_lists', 'raw_headers'),
            'raw_rows' => ! Schema::hasColumn('email_lists', 'raw_rows'),
            'settings' => ! Schema::hasColumn('email_lists', 'settings'),
        ]));

        if ($missingListColumns !== []) {
            Schema::table('email_lists', function (Blueprint $table) {
                if (! Schema::hasColumn('email_lists', 'source_type')) {
                    $table->string('source_type')->nullable()->after('stored_file_path');
                }
                if (! Schema::hasColumn('email_lists', 'column_schema')) {
                    $table->json('column_schema')->nullable()->after('source_type');
                }
                if (! Schema::hasColumn('email_lists', 'raw_headers')) {
                    $table->json('raw_headers')->nullable()->after('column_schema');
                }
                if (! Schema::hasColumn('email_lists', 'raw_rows')) {
                    $table->longText('raw_rows')->nullable()->after('raw_headers');
                }
                if (! Schema::hasColumn('email_lists', 'settings')) {
                    $table->json('settings')->nullable()->after('raw_rows');
                }
            });
        }

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->index('list_id', 'email_contacts_list_id_support_index');
            });
        } catch (Throwable) {
        }

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->dropUnique('email_contacts_list_id_email_unique');
            });
        } catch (Throwable) {
        }

        Schema::table('email_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('email_contacts', 'row_position')) {
                $table->unsignedInteger('row_position')->default(0)->after('list_id');
            }
            if (! Schema::hasColumn('email_contacts', 'data')) {
                $table->json('data')->nullable()->after('email');
            }
            if (! Schema::hasColumn('email_contacts', 'is_email_valid')) {
                $table->boolean('is_email_valid')->default(true)->after('data');
            }
            if (! Schema::hasColumn('email_contacts', 'is_duplicate_email')) {
                $table->boolean('is_duplicate_email')->default(false)->after('is_email_valid');
            }
        });

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->index(['list_id', 'row_position']);
            });
        } catch (Throwable) {
        }

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->index(['list_id', 'status']);
            });
        } catch (Throwable) {
        }
    }

    public function down(): void
    {
        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->dropIndex(['list_id', 'row_position']);
            });
        } catch (Throwable) {
        }

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->dropIndex(['list_id', 'status']);
            });
        } catch (Throwable) {
        }

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->dropIndex('email_contacts_list_id_support_index');
            });
        } catch (Throwable) {
        }

        Schema::table('email_contacts', function (Blueprint $table) {
            $table->dropColumn([
                'row_position',
                'data',
                'is_email_valid',
                'is_duplicate_email',
            ]);
        });

        Schema::table('email_contacts', function (Blueprint $table) {
            $table->unique(['list_id', 'email']);
        });

        Schema::table('email_lists', function (Blueprint $table) {
            $table->dropColumn([
                'source_type',
                'column_schema',
                'raw_headers',
                'raw_rows',
                'settings',
            ]);
        });
    }
};

