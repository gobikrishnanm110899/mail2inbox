<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'credits' => fake()->numberBetween(250, 5000),
            'remember_token' => Str::random(10),
            'plan_id' => Plan::query()->inRandomOrder()->value('id'),
            'timezone' => fake()->timezone(),
            'status' => 'active',
            'notes' => fake()->boolean(25) ? fake()->sentence() : null,
        ];
    }
}
