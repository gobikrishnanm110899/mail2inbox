<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'price' => 19,
                'email_limit' => 5000,
                'description' => 'Launch your first campaigns with list uploads, templates, and reporting.',
            ],
            [
                'name' => 'Growth',
                'price' => 49,
                'email_limit' => 25000,
                'description' => 'Scale outreach with larger audiences, recurring campaigns, and billing tools.',
            ],
            [
                'name' => 'Scale',
                'price' => 99,
                'email_limit' => 100000,
                'description' => 'For high-volume senders who need richer analytics and operational flexibility.',
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(
                ['name' => $plan['name']],
                $plan,
            );
        }
    }
}
