<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        $types = array_keys(Customer::types());

        return [
            'name' => fake()->name(),
            'phone' => '09'.fake()->numerify('#########'),
            'type' => fake()->randomElement($types),
            'notes' => fake()->optional()->paragraph(),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => ['type' => Customer::TYPE_OWNER]);
    }

    public function buyer(): static
    {
        return $this->state(fn () => ['type' => Customer::TYPE_BUYER]);
    }

    public function both(): static
    {
        return $this->state(fn () => ['type' => Customer::TYPE_BOTH]);
    }

    public function forAgency(int $agencyId): static
    {
        return $this->state(fn () => ['agency_id' => $agencyId]);
    }

    public function assignedTo(User $user): static
    {
        return $this->state(fn () => ['assigned_user_id' => $user->id]);
    }
}