<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_smtp_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('label', 190);
            $table->string('host', 190);
            $table->unsignedSmallInteger('port')->default(587);
            $table->string('username', 190)->nullable();
            $table->text('password')->nullable(); // encrypted
            $table->string('encryption', 10)->nullable(); // tls | ssl | null
            $table->string('from_address', 190);
            $table->string('from_name', 190);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_smtp_credentials');
    }
};
