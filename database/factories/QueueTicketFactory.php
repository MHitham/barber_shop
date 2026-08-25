<?php

namespace Database\Factories;

use App\Enums\QueueTicketStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\QueueTicket>
 */
class QueueTicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'customer_id' => null,
            'number' => fake()->numberBetween(1, 200),
            'queue_date' => now()->toDateString(),
            'status' => QueueTicketStatus::Waiting,
            'serving_started_at' => null,
            'notified_at' => null,
        ];
    }

    public function number(int $number): static
    {
        return $this->state(fn () => ['number' => $number]);
    }

    public function forDate(string $date): static
    {
        return $this->state(fn () => ['queue_date' => $date]);
    }

    /**
     * On the chair — still holds its number.
     */
    public function serving(): static
    {
        return $this->state(fn () => [
            'status' => QueueTicketStatus::Serving,
            'serving_started_at' => now(),
        ]);
    }

    /**
     * Finished — releases its number for reuse.
     */
    public function completed(): static
    {
        return $this->state(fn () => ['status' => QueueTicketStatus::Completed]);
    }

    /**
     * Cancelled — releases its number for reuse.
     */
    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => QueueTicketStatus::Cancelled]);
    }
}
