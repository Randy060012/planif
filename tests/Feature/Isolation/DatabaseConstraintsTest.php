<?php

namespace Tests\Feature\Isolation;

use App\Models\Business;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La base refuse elle-même les données incohérentes. Les insertions passent par
 * `insert()`, sans événement de modèle, pour contourner les contrôles du code.
 */
class DatabaseConstraintsTest extends TestCase
{
    use RefreshDatabase;

    private Business $a;

    private Business $b;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->a, $this->b] = Business::factory()->count(2)->create();
    }

    public function test_a_shift_cannot_link_two_businesses(): void
    {
        $employee = $this->inBusiness($this->a, fn () => Employee::factory()->create());
        $siteA = $this->inBusiness($this->a, fn () => Site::factory()->create());
        $siteB = $this->inBusiness($this->b, fn () => Site::factory()->create());

        $this->insertShift($employee, $siteA);
        $this->assertDatabaseCount('shifts', 1);

        $this->assertRefused('shifts_business_id_site_id_foreign', fn () => $this->insertShift($employee, $siteB));
        $this->assertRefused('shifts_business_id_employee_id_foreign', fn () => $this->insertShift($employee, $siteB, ['business_id' => $this->b->id]));
    }

    public function test_an_employee_cannot_use_a_site_or_contract_of_another_business(): void
    {
        [$site, $contract] = $this->inBusiness($this->b, fn () => [Site::factory()->create(), ContractType::factory()->create()]);

        $this->inBusiness($this->a, function () use ($site, $contract): void {
            $this->assertRefused('home_site_id_foreign', fn () => Employee::factory()->create(['home_site_id' => $site->id]));
            $this->assertRefused('contract_type_id_foreign', fn () => Employee::factory()->create(['contract_type_id' => $contract->id]));
        });
    }

    public function test_a_shift_must_end_after_it_starts(): void
    {
        [$employee, $site] = $this->inBusiness($this->a, fn () => [Employee::factory()->create(), Site::factory()->create()]);

        $this->assertRefused('shifts_range_chk', fn () => $this->insertShift($employee, $site, ['ends_at' => '2026-10-05 08:00:00']));
    }

    public function test_a_matricule_is_unique_per_business_only(): void
    {
        $this->inBusiness($this->a, fn () => Employee::factory()->create(['matricule' => 'EMP-0001']));
        $this->inBusiness($this->b, fn () => Employee::factory()->create(['matricule' => 'EMP-0001']));
        $this->assertDatabaseCount('employees', 2);

        $this->inBusiness($this->a, fn () => $this->assertRefused(
            'employees_business_id_matricule_unique',
            fn () => Employee::factory()->create(['matricule' => 'EMP-0001']),
        ));
    }

    public function test_linked_data_blocks_deletion(): void
    {
        $this->inBusiness($this->a, function (): void {
            $employee = Employee::factory()->create();

            $this->assertRefused('home_site_id_foreign', fn () => $employee->homeSite->delete());
        });

        $this->assertRefused('business_id_foreign', fn () => $this->a->delete());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function insertShift(Employee $employee, Site $site, array $overrides = []): void
    {
        Shift::withoutGlobalScopes()->insert([
            'business_id' => $this->a->id,
            'employee_id' => $employee->id,
            'site_id' => $site->id,
            'starts_at' => '2026-10-05 08:00:00',
            'ends_at' => '2026-10-05 16:00:00',
            'duration_minutes' => 480,
            'created_by' => User::factory()->create()->id,
            ...$overrides,
        ]);
    }

    private function assertRefused(string $constraint, callable $write): void
    {
        try {
            $write();
        } catch (QueryException $exception) {
            $this->assertStringContainsString($constraint, $exception->getMessage());

            return;
        }

        $this->fail("La base a accepté une écriture que {$constraint} devait refuser.");
    }
}
