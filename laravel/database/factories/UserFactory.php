<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * agency_id در Fillable نیست تا از ورودی کاربر تزریق نشود؛
     * در محیط آزمون factory به‌صورت صریح مقداردهی می‌کند.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function newModel(array $attributes = []): User
    {
        $model = new User;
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
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('09#########'),
            'email' => null,
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'remember_token' => Str::random(10),
        ];
    }

    public function manager(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_MANAGER,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => User::STATUS_INACTIVE,
        ]);
    }
}
