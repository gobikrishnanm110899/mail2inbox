<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('clients')) {
            $hasName = Schema::hasColumn('clients', 'name');
            $hasEmail = Schema::hasColumn('clients', 'email');
            $hasEmailVerifiedAt = Schema::hasColumn('clients', 'email_verified_at');
            $hasPassword = Schema::hasColumn('clients', 'password');
            $hasCredits = Schema::hasColumn('clients', 'credits');
            $hasRememberToken = Schema::hasColumn('clients', 'remember_token');

            if (! $hasName || ! $hasEmail || ! $hasEmailVerifiedAt || ! $hasPassword || ! $hasCredits || ! $hasRememberToken) {
                Schema::table('clients', function (Blueprint $table) use ($hasName, $hasEmail, $hasEmailVerifiedAt, $hasPassword, $hasCredits, $hasRememberToken): void {
                    if (! $hasName) {
                        $table->string('name')->nullable()->after('id');
                    }

                    if (! $hasEmail) {
                        $table->string('email')->nullable()->after($hasName ? 'name' : 'id');
                    }

                    if (! $hasEmailVerifiedAt) {
                        $table->timestamp('email_verified_at')->nullable()->after($hasEmail ? 'email' : 'name');
                    }

                    if (! $hasPassword) {
                        $table->string('password')->nullable()->after($hasEmailVerifiedAt ? 'email_verified_at' : 'email');
                    }

                    if (! $hasCredits) {
                        $table->unsignedInteger('credits')->default(0)->after($hasPassword ? 'password' : 'email_verified_at');
                    }

                    if (! $hasRememberToken) {
                        $table->rememberToken()->after($hasCredits ? 'credits' : 'password');
                    }
                });
            }

            if (Schema::hasColumn('clients', 'user_id')) {
                try {
                    Schema::table('clients', function (Blueprint $table): void {
                        $table->unsignedBigInteger('user_id')->nullable()->change();
                    });
                } catch (\Throwable $exception) {
                    $driver = Schema::getConnection()->getDriverName();

                    if ($driver === 'mysql') {
                        DB::statement('ALTER TABLE clients MODIFY user_id BIGINT UNSIGNED NULL');
                    } else {
                        report($exception);
                    }
                }
            }
        }

        if (Schema::hasTable('users')) {
            $users = DB::table('users')->orderBy('id')->get();
            $hasClientUserId = Schema::hasTable('clients') && Schema::hasColumn('clients', 'user_id');

            foreach ($users as $user) {
                if (($user->role ?? null) === 'admin') {
                    DB::table('admins')->updateOrInsert(
                        ['email' => $user->email],
                        [
                            'name' => $user->name,
                            'email_verified_at' => $user->email_verified_at,
                            'password' => $user->password,
                            'remember_token' => $user->remember_token,
                            'created_at' => $user->created_at ?? now(),
                            'updated_at' => now(),
                        ],
                    );

                    continue;
                }

                if (($user->role ?? null) !== 'client') {
                    continue;
                }

                $existingClient = null;

                if ($hasClientUserId) {
                    $existingClient = DB::table('clients')->where('user_id', $user->id)->first();
                }

                if (! $existingClient && Schema::hasColumn('clients', 'email')) {
                    $existingClient = DB::table('clients')->where('email', $user->email)->first();
                }

                $payload = [
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'password' => $user->password,
                    'credits' => $user->credits ?? 0,
                    'remember_token' => $user->remember_token,
                    'updated_at' => now(),
                ];

                if ($existingClient) {
                    DB::table('clients')->where('id', $existingClient->id)->update($payload);
                } else {
                    DB::table('clients')->insert(array_merge($payload, [
                        'plan_id' => null,
                        'phone' => null,
                        'website' => null,
                        'address' => null,
                        'timezone' => config('app.timezone', 'UTC'),
                        'status' => 'active',
                        'notes' => 'Migrated from legacy users table.',
                        'created_at' => $user->created_at ?? now(),
                    ]));
                }
            }

            if ($hasClientUserId) {
                DB::table('clients')->whereNotNull('user_id')->update([
                    'user_id' => null,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
