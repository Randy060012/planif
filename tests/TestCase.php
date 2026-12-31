<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\Businesses\BusinessService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function context(): BusinessContext
    {
        return app(BusinessContext::class);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    protected function inBusiness(Business $business, callable $callback): mixed
    {
        return $this->context()->runAs($business, $callback);
    }

    /** Entreprise complète : réglages, contrats et modèles de départ. */
    protected function newBusiness(array $attributes = []): Business
    {
        return app(BusinessService::class)->create(
            ['name' => fake()->company(), 'code' => fake()->unique()->bothify('ENT-####??'), 'timezone' => 'Europe/Paris', ...$attributes],
            '+33',
        );
    }

    protected function member(Business $business, Role $role): User
    {
        $user = User::factory()->create();
        $business->users()->attach($user, ['role' => $role]);

        return $user;
    }

    protected function actingAsRole(Role $role, Business $business): static
    {
        return $this->actingAs($this->member($business, $role));
    }
}
