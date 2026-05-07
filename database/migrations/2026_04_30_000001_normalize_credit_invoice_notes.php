<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoices')) {
            return;
        }

        DB::table('invoices')
            ->where('notes', 'like', 'Credit purchase for %')
            ->update(['notes' => 'Credit purchase.']);

        DB::table('invoices')
            ->where('notes', 'like', 'Admin credit grant for %')
            ->update(['notes' => 'Admin credit grant.']);
    }

    public function down(): void
    {
        //
    }
};
