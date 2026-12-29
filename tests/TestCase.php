<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use App\Services\BusinessContext;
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
