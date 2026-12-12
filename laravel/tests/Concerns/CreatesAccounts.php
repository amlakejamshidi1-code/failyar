<?php

namespace Tests\Concerns;

use App\Models\Agency;
use App\Models\User;

trait CreatesAccounts
{
    protected string $plainPassword = 'secret-password';

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createAgency(array $attributes = []): Agency
    {
        return Agency::factory()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createUser(Agency $agency, array $attributes = []): User
    {
        return User::factory()
            ->for($agency)
            ->create(array_merge(['password' => $this->plainPassword], $attributes));
    }

    /**
     * Create a second agency with its own manager for cross-agency isolation tests.
     *
     * @return array{agency: Agency, user: User}
     */
    protected function createOtherAgencyWithUser(array $userAttributes = []): array
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency, array_merge(['role' => User::ROLE_MANAGER], $userAttributes));

        return ['agency' => $agency, 'user' => $user];
    }

}
