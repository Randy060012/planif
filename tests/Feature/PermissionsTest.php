<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Import;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Matrice de la section 4 du cahier, recopiée à la main pour vérifier la
     * configuration : action => [admin, grh, planificateur].
     */
    private const MATRIX = [
        'businesses.manage' => [false, false, false],
        'dashboard.consolidated' => [false, false, false],
        'users.manage' => [true, false, false],
        'settings.manage' => [true, false, false],
        'sites.view' => [true, true, true],
        'sites.manage' => [true, true, false],
        'contract_types.view' => [true, true, true],
        'contract_types.manage' => [true, true, false],
        'employees.view' => [true, true, true],
        'employees.manage' => [true, true, false],
        'employees.import' => [true, true, false],
        'shifts.view' => [true, true, true],
        'shifts.manage' => [true, true, true],
        'shifts.revert_to_draft' => [true, true, false],
        'shift_templates.view' => [true, true, true],
        'shift_templates.manage' => [true, true, true],
        'reports.export' => [true, true, true],
        'audit.view' => [true, true, false],
    ];

    public function test_the_matrix_covers_every_configured_action(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(self::MATRIX), array_keys(config('permissions')));
    }

    /**
     * @return array<string, array{Role, int}>
     */
    public static function roles(): array
    {
        return ['admin' => [Role::Admin, 0], 'grh' => [Role::Grh, 1], 'planificateur' => [Role::Planificateur, 2]];
    }

    #[DataProvider('roles')]
    public function test_each_role_has_exactly_its_rights(Role $role, int $column): void
    {
        $business = Business::factory()->create();
        $user = $this->member($business, $role);

        $this->inBusiness($business, function () use ($user, $column): void {
            foreach (self::MATRIX as $action => $expected) {
                $this->assertSame($expected[$column], Gate::forUser($user)->allows($action), $action);
            }
        });
    }

    #[DataProvider('roles')]
    public function test_policies_follow_the_matrix(Role $role, int $column): void
    {
        $business = Business::factory()->create();
        $user = $this->member($business, $role);
        $policies = [
            [Site::class, 'sites.manage'],
            [ContractType::class, 'contract_types.manage'],
            [Employee::class, 'employees.manage'],
            [Shift::class, 'shifts.manage'],
            [ShiftTemplate::class, 'shift_templates.manage'],
            [Import::class, 'employees.import'],
        ];

        $this->inBusiness($business, function () use ($user, $column, $policies): void {
            $gate = Gate::forUser($user);

            foreach ($policies as [$class, $action]) {
                $expected = self::MATRIX[$action][$column];
                $this->assertSame($expected, $gate->allows('create', $class), "create {$class}");
                $this->assertSame($expected, $gate->allows('update', $class::factory()->create()), "update {$class}");
                $this->assertFalse($gate->allows('delete', $class::factory()->create()), "delete {$class}");
            }

            $this->assertSame(self::MATRIX['shifts.revert_to_draft'][$column], $gate->allows('revertToDraft', Shift::factory()->create()));
            $this->assertSame(self::MATRIX['audit.view'][$column], $gate->allows('viewAny', AuditLog::class));
            $this->assertSame(self::MATRIX['settings.manage'][$column], $gate->allows('viewAny', Setting::class));
            $this->assertSame(self::MATRIX['users.manage'][$column], $gate->allows('viewAny', User::class));
            $this->assertFalse($gate->allows('create', Business::class));
        });
    }

    public function test_the_role_depends_on_the_active_business(): void
    {
        [$a, $b] = Business::factory()->count(2)->create();
        $user = $this->member($a, Role::Admin);
        $b->users()->attach($user, ['role' => Role::Planificateur]);

        $this->assertTrue($this->inBusiness($a, fn () => $user->can('settings.manage')));
        $this->assertFalse($this->inBusiness($b, fn () => $user->can('settings.manage')));
        $this->assertFalse($user->can('settings.manage'), 'Sans entreprise active, aucun droit.');
    }

    public function test_a_policy_refuses_a_record_of_another_business(): void
    {
        [$a, $b] = Business::factory()->count(2)->create();
        $admin = $this->member($a, Role::Admin);
        $site = $this->inBusiness($b, fn () => Site::factory()->create());

        $this->assertFalse($this->inBusiness($a, fn () => $admin->can('view', $site)));
        $this->assertFalse($this->inBusiness($a, fn () => $admin->can('update', $site)));
    }

    public function test_an_admin_manages_only_the_team_of_the_active_business(): void
    {
        [$a, $b] = Business::factory()->count(2)->create();
        $admin = $this->member($a, Role::Admin);
        $colleague = $this->member($a, Role::Grh);
        $stranger = $this->member($b, Role::Grh);
        $owner = User::factory()->owner()->create();
        $a->users()->attach($owner, ['role' => Role::Admin]);

        $this->inBusiness($a, function () use ($admin, $colleague, $stranger, $owner): void {
            $this->assertTrue($admin->can('update', $colleague));
            $this->assertFalse($admin->can('update', $stranger));
            $this->assertFalse($admin->can('update', $owner));
        });
    }

    public function test_the_owner_has_every_right(): void
    {
        $owner = User::factory()->owner()->create();

        $this->inBusiness(Business::factory()->create(), function () use ($owner): void {
            foreach (array_keys(self::MATRIX) as $action) {
                $this->assertTrue($owner->can($action), $action);
            }
        });
    }
}
