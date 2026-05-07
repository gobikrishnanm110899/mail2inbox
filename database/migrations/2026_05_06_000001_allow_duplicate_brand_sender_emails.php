<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('brands')) {
            return;
        }

        if ($this->hasIndex('brands', 'companies_client_email_unique')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->dropUnique('companies_client_email_unique');
            });
        }

        if (! $this->hasIndex('brands', 'brands_email_index')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->index('email', 'brands_email_index');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('brands')) {
            return;
        }

        if ($this->hasIndex('brands', 'brands_email_index')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->dropIndex('brands_email_index');
            });
        }

        if (! $this->hasIndex('brands', 'companies_client_email_unique')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->unique(['client_id', 'email'], 'companies_client_email_unique');
            });
        }
    }

    private function hasIndex(string $table, string $index): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            $rows = DB::select("pragma index_list('".$table."')");

            foreach ($rows as $row) {
                if (($row->name ?? null) === $index) {
                    return true;
                }
            }

            return false;
        }

        $database = DB::getDatabaseName();
        $rows = DB::select(
            'select 1 from information_schema.statistics where table_schema = ? and table_name = ? and index_name = ? limit 1',
            [$database, $table, $index]
        );

        return $rows !== [];
    }
};
