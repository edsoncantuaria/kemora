<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'property_id' => Property::factory(),
            'category' => fake()->randomElement(Expense::CATEGORIES),
            'description' => fake()->sentence(4),
            'amount_cents' => fake()->numberBetween(5000, 30000),
            'spent_on' => now()->toDateString(),
            'deductible' => false,
        ];
    }
}
