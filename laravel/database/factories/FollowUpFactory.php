<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\FollowUp;
use App\Support\FollowUpOptions;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<FollowUp>
 */
class FollowUpFactory extends Factory
{
    protected $model = FollowUp::class;

    /**
     * agency_id و assigned_user_id در Fillable نیستند؛ در آزمون صریح مقداردهی می‌شوند.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function newModel(array $attributes = []): FollowUp
    {
        $model = new FollowUp;
        $model->forceFill($attributes);

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agency_id' => Agency::factory(),
            'type' => fake()->randomElement(FollowUpOptions::typeKeys()),
            'due_at' => Carbon::now()->addDay(),
            'result' => null,
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'completed_at' => Carbon::now(),
            'result' => 'نتیجهٔ آزمون',
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (): array => ['due_at' => Carbon::now()->subDays(2)]);
    }

    public function forAgency(int $agencyId): static
    {
        return $this->state(fn (): array => ['agency_id' => $agencyId]);
    }

    public function assignedTo(int $userId): static
    {
        return $this->state(fn (): array => ['assigned_user_id' => $userId]);
    }
}
