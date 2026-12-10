<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(6),
            'description' => fake()->paragraphs(2, true),
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Normal,
            'category_id' => Category::factory(),
            'requester_id' => User::factory(),
            'assignee_id' => null,
            'created_at' => now(),
            'due_at' => now()->addHours(TicketPriority::Normal->slaHours()),
        ];
    }

    public function priority(TicketPriority $priority): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => $priority,
            'due_at' => now()->addHours($priority->slaHours()),
        ]);
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'resolved_at' => $status->isActive() ? null : now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => ['created_at' => now()->subDays(3), 'due_at' => now()->subHour()]);
    }
}
