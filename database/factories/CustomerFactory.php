<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            // Valid Egyptian mobile in E.164, matching how the app stores it.
            'phone' => '+2010'.fake()->numerify('########'),
            'notes' => null,
        ];
    }

    /**
     * A customer saved with a name only (phone is optional).
     */
    public function withoutPhone(): static
    {
        return $this->state(fn (array $attributes) => ['phone' => null]);
    }
}
