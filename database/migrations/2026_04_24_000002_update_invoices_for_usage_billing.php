<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->index('client_id', 'invoices_client_id_idx');
            $table->dropUnique('invoices_client_billing_month_unique');
            $table->decimal('unit_rate', 10, 2)->default(0.10)->after('plan_price');
            $table->timestamp('emailed_at')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn([
                'unit_rate',
                'emailed_at',
            ]);

            $table->dropIndex('invoices_client_id_idx');
            $table->unique(['client_id', 'billing_month'], 'invoices_client_billing_month_unique');
        });
    }
};
