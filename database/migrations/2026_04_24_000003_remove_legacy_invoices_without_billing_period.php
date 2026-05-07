<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('invoices')
            ->whereNull('billing_month')
            ->whereNull('period_start')
            ->whereNull('period_end')
            ->delete();
    }

    public function down(): void
    {
        //
    }
};
