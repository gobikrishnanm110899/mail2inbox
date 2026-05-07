<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('branches') && ! Schema::hasTable('brands')) {
            Schema::rename('branches', 'brands');
        }

        if (! Schema::hasTable('brand_from_emails')) {
            Schema::create('brand_from_emails', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
                $table->string('local_part', 120);
                $table->string('from_address', 190);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('brands')) {
            $brands = DB::table('brands')->get(['id', 'email']);

            foreach ($brands as $brand) {
                $exists = DB::table('brand_from_emails')->where('brand_id', $brand->id)->exists();

                if ($exists) {
                    continue;
                }

                $email = strtolower(trim((string) $brand->email));
                $localPart = str_contains($email, '@') ? explode('@', $email, 2)[0] : $email;

                if ($localPart === '') {
                    continue;
                }

                DB::table('brand_from_emails')->insert([
                    'brand_id' => $brand->id,
                    'local_part' => $localPart,
                    'from_address' => $email,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_from_emails');

        if (Schema::hasTable('brands') && ! Schema::hasTable('branches')) {
            Schema::rename('brands', 'branches');
        }
    }
};
