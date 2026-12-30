<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agency_id' => Agency::factory(),
            'user_id' => User::factory(),
            'title' => 'ملک جدید مطابق تقاضا',
            'body' => 'یک ملک تازه با تقاضای ثبت‌شدهٔ شما هم‌خوانی دارد.',
            'type' => Notification::TYPE_MATCH,
            'link' => '/properties',
            'read_at' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(fn (): array => ['read_at' => now()]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'agency_id' => $user->agency_id,
        ]);
    }

    public function system(): static
    {
        return $this->state(fn (): array => [
            'type' => Notification::TYPE_SYSTEM,
            'link' => null,
        ]);
    }
}
