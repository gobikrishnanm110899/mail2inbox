<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->string('customer_name')->nullable()->after('invoice_number');
            $table->string('customer_email')->nullable()->after('customer_name');
            $table->decimal('subtotal', 10, 2)->default(0)->after('amount');
            $table->decimal('tax_rate', 5, 2)->default(18)->after('subtotal');
            $table->decimal('tax_amount', 10, 2)->default(0)->after('tax_rate');
            $table->decimal('total_amount', 10, 2)->default(0)->after('tax_amount');
            $table->text('notes')->nullable()->after('total_amount');
        });

        DB::table('invoices')
            ->update([
                'customer_name' => DB::raw("COALESCE(customer_name, invoice_number)"),
                'customer_email' => DB::raw("COALESCE(customer_email, '')"),
                'subtotal' => DB::raw('CASE WHEN subtotal = 0 THEN amount ELSE subtotal END'),
                'tax_amount' => DB::raw('CASE WHEN tax_amount = 0 THEN ROUND(amount * 0.18, 2) ELSE tax_amount END'),
                'total_amount' => DB::raw('CASE WHEN total_amount = 0 THEN amount ELSE total_amount END'),
            ]);
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'customer_name',
                'customer_email',
                'subtotal',
                'tax_rate',
                'tax_amount',
                'total_amount',
                'notes',
            ]);
        });
    }
};
