<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Company;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'credits' => fake()->numberBetween(250, 5000),
            'plan_id' => Plan::query()->inRandomOrder()->value('id'),
            'name' => fake()->company(),
            'email' => fake()->companyEmail(),
            'contact_person' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'website' => fake()->url(),
            'address' => fake()->address(),
            'pincode' => fake()->postcode(),
            'gst_number' => strtoupper(fake()->bothify('##?????####?##')),
            'timezone' => fake()->timezone(),
            'status' => 'active',
            'notes' => fake()->boolean(25) ? fake()->sentence() : null,
        ];
    }
}
