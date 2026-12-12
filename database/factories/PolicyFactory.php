<?php

namespace Database\Factories;

use App\Models\Policy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Policy>
 */
class PolicyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'yasmina_id' => fake()->unique()->numberBetween(1000, 99999),
            'insurance_provider' => 'walaa',
            'price' => 603.75,
            'status' => Policy::STATUS_AWAITING_PAYMENT,
            'customer_name' => fake()->name(),
            'customer_name_ar' => 'عميل',
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => '+966501234567',
            'customer_birthdate' => '1990-01-01',
            'customer_nationality' => 'SA',
            'customer_national_id' => (string) fake()->numerify('10########'),
            'property_cost' => 500000,
            'building_type' => 'villa',
            'building_age' => 5,
            'apartment_size' => 300,
            'address' => ['city_name' => 'Riyadh'],
            'start_date' => now()->addDays(2),
            'payment_url' => 'https://staging.yasmina.ai/short/TEST',
        ];
    }
}
