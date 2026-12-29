<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoBusinessSeeder;
use Database\Seeders\OwnerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['planning.seed' => [
            'owner_name' => 'Propriétaire',
            'owner_email' => 'Proprio@example.com',
            'owner_password' => 'mot-de-passe-proprio',
            'demo_password' => 'mot-de-passe-demo',
        ]]);
    }

    public function test_the_demo_data_is_complete_and_can_be_seeded_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('proprio@example.com', User::where('is_owner', true)->sole()->email);
        $this->assertDatabaseCount('businesses', 2);

        foreach (Business::with('users')->get() as $business) {
            $this->assertCount(2, $business->users);

            $this->inBusiness($business, function () use ($business): void {
                $this->assertSame(3, $business->contractTypes()->count());
                $this->assertSame(3, $business->shiftTemplates()->count());
                $this->assertGreaterThanOrEqual(2, $business->sites()->count());
                $this->assertSame(10, $business->employees()->count());

                $weekStart = now($business->timezone)->startOfWeek()->utc();
                $overQuota = $business->employees()->with('contractType')
                    ->withSum(['shifts' => fn ($shifts) => $shifts
                        ->where('starts_at', '>=', $weekStart)
                        ->where('starts_at', '<', $weekStart->copy()->addWeek())], 'duration_minutes')
                    ->get()
                    ->filter(fn ($employee) => $employee->shifts_sum_duration_minutes > $employee->weeklyQuota() * 60);
                $this->assertNotEmpty($overQuota, 'La démonstration doit contenir un dépassement de quota.');
            });
        }
    }

    public function test_demo_data_is_never_created_in_production(): void
    {
        $this->app['env'] = 'production';

        app(DemoBusinessSeeder::class)->run(...$this->demoSeederArguments());

        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_the_owner_needs_a_long_enough_password(): void
    {
        config(['planning.seed.owner_password' => 'court']);

        $this->expectException(RuntimeException::class);

        $this->seed(OwnerSeeder::class);
    }

    /**
     * @return list<object>
     */
    private function demoSeederArguments(): array
    {
        return array_map(
            fn ($parameter) => app($parameter->getType()->getName()),
            (new \ReflectionMethod(DemoBusinessSeeder::class, 'run'))->getParameters(),
        );
    }
}
