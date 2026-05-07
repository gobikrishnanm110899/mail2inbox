<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_smtp_credentials', function (Blueprint $table) {
            if (! Schema::hasColumn('admin_smtp_credentials', 'client_id')) {
                $table->foreignId('client_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('clients')
                    ->cascadeOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('admin_smtp_credentials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
        });
    }
};
