<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->date('billing_month')->nullable()->after('status');
            $table->date('period_start')->nullable()->after('billing_month');
            $table->date('period_end')->nullable()->after('period_start');
            $table->unsignedInteger('sent_emails')->default(0)->after('period_end');
            $table->string('plan_name')->nullable()->after('sent_emails');
            $table->decimal('plan_price', 10, 2)->nullable()->after('plan_name');

            $table->unique(['client_id', 'billing_month'], 'invoices_client_billing_month_unique');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique('invoices_client_billing_month_unique');
            $table->dropColumn([
                'billing_month',
                'period_start',
                'period_end',
                'sent_emails',
                'plan_name',
                'plan_price',
            ]);
        });
    }
};
