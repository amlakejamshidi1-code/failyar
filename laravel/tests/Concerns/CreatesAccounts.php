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
}
