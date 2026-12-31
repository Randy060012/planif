<?php

namespace Tests\Feature\Records;

use App\Enums\EmployeeStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Models\User;
use App\Services\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecordsTest extends TestCase
{
    use RefreshDatabase;

    private Business $a;

    private Business $b;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->a, $this->b] = [$this->newBusiness(), $this->newBusiness()];
    }

    #[DataProvider('pages')]
    public function test_pages_follow_the_rights_matrix(string $page, array $allowed): void
    {
        foreach (Role::cases() as $role) {
            $response = $this->actingAsRole($role, $this->a)->get($page);
            in_array($role->value, $allowed, true) ? $response->assertOk() : $response->assertForbidden();
        }
    }

    public static function pages(): array
    {
        [$all, $hr, $admin] = [['admin', 'grh', 'planificateur'], ['admin', 'grh'], ['admin']];

        return [
            'sites' => ['/sites', $all],
            'ajout site' => ['/sites/creer', $hr],
            'employés' => ['/employes', $all],
            'données employés' => ['/employes/donnees', $all],
            'ajout employé' => ['/employes/creer', $hr],
            'contrats' => ['/contrats', $all],
            'ajout contrat' => ['/contrats/creer', $hr],
            'modèles' => ['/modeles-creneaux', $all],
            'ajout modèle' => ['/modeles-creneaux/creer', $all],
            'paramètres' => ['/parametres', $admin],
            'utilisateurs' => ['/parametres/utilisateurs', $admin],
            'invitation' => ['/parametres/utilisateurs/inviter', $admin],
            'entreprises' => ['/entreprises', []],
        ];
    }

    public function test_every_record_page_renders_and_escapes_its_data(): void
    {
        [$site, $employee, $contract, $template] = $this->inBusiness($this->a, function (): array {
            $site = Site::factory()->create(['name' => '<script>x</script>']);
            $employee = $this->employee($site, ['notes' => '<b>note</b>']);
            Shift::factory()->create(['employee_id' => $employee, 'site_id' => $site, 'starts_at' => now(), 'ends_at' => now()->addHours(8)]);

            return [$site, $employee, ContractType::first(), ShiftTemplate::first()];
        });
        $this->actingAs(User::factory()->owner()->create())->withSession(['active_business_id' => $this->a->id]);

        foreach (['/sites', "/sites/{$site->id}", "/sites/{$site->id}/modifier", "/employes/{$employee->id}", "/employes/{$employee->id}/modifier", "/contrats/{$contract->id}/modifier", "/modeles-creneaux/{$template->id}/modifier", '/modeles-creneaux', '/entreprises', '/entreprises/creer', "/entreprises/{$this->a->id}/modifier", '/parametres'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('<script>x', false)->assertDontSee('<b>note', false);
        }

        $this->assertStringNotContainsString('<script>x', $this->getJson('/employes/donnees')->assertOk()->json('data.0.2'));
    }

    public function test_a_site_is_created_then_deactivated_and_never_deleted(): void
    {
        $this->actingAsRole(Role::Grh, $this->a);
        $data = ['business_id' => $this->a->id, 'name' => 'Site Nord', 'code' => 'NORD', 'is_active' => 1];

        $this->post('/sites', $data)->assertRedirect();
        $this->post('/sites', $data)->assertSessionHasErrors('code');
        $site = $this->inBusiness($this->a, fn () => Site::sole());
        $this->get('/sites')->assertSee('Site Nord');
        $this->put("/sites/{$site->id}", [...$data, 'is_active' => 0])->assertRedirect();
        $this->delete("/sites/{$site->id}", $data)->assertStatus(405);

        $this->assertSame(['created', 'deactivated'], AuditLog::where('entity_type', 'sites')->orderBy('id')->pluck('action')->all());
        $this->assertSame($this->a->id, AuditLog::where('entity_type', 'sites')->first()->business_id);

        $this->actingAsRole(Role::Grh, $this->b)->withSession(['active_business_id' => $this->b->id])
            ->post('/sites', [...$data, 'business_id' => $this->b->id])->assertSessionHasNoErrors();
    }

    public function test_an_employee_keeps_to_their_business(): void
    {
        $foreign = $this->inBusiness($this->b, fn () => Site::factory()->create());
        $this->actingAsRole(Role::Grh, $this->a);
        $data = $this->employeeData();

        $this->post('/employes', [...$data, 'home_site_id' => $foreign->id])->assertSessionHasErrors('home_site_id');
        $this->post('/employes', [...$data, 'contract_type_id' => $this->inBusiness($this->b, fn () => ContractType::first()->id)])->assertSessionHasErrors('contract_type_id');
        $this->post('/employes', [...$data, 'matricule' => 'M1'])->assertSessionHasNoErrors();
        $this->post('/employes', [...$data, 'matricule' => 'M1'])->assertSessionHasErrors('matricule');

        $this->inBusiness($this->b, fn () => $this->assertTrue($this->employee($foreign, ['matricule' => 'M1'])->exists));
    }

    public function test_matricule_phone_and_hours_are_normalized(): void
    {
        $this->actingAsRole(Role::Grh, $this->a);
        $data = $this->employeeData();

        $this->post('/employes', [...$data, 'phone' => '06 12 34 56 78', 'weekly_hours_override' => '24,5'])->assertSessionHasNoErrors();
        $this->post('/employes', [...$data, 'phone' => '0041791234567'])->assertSessionHasNoErrors();
        $this->post('/employes', [...$data, 'phone' => 'abc'])->assertSessionHasErrors('phone');

        $this->inBusiness($this->a, function (): void {
            [$first, $second] = Employee::with('contractType')->orderBy('id')->get()->all();
            $this->assertSame(['EMP-0001', '+33612345678', 24.5], [$first->matricule, $first->phone, $first->weeklyQuota()]);
            $this->assertSame(['EMP-0002', '+41791234567', 35.0], [$second->matricule, $second->phone, $second->weeklyQuota()]);
            app(SettingsRepository::class)->set('phone_strip_leading_zero', false);
        });

        $this->post('/employes', [...$data, 'phone' => '0712345678'])->assertSessionHasNoErrors();
        $this->inBusiness($this->a, fn () => $this->assertSame('+330712345678', Employee::latest('id')->first()->phone));
    }

    public function test_the_employee_table_searches_filters_and_stays_in_its_business(): void
    {
        $this->inBusiness($this->b, fn () => $this->employee(Site::factory()->create(), ['last_name' => 'Étranger']));
        $this->inBusiness($this->a, function (): void {
            [$north, $south] = [Site::factory()->create(['name' => 'Nord']), Site::factory()->create(['name' => 'Sud'])];
            $busy = $this->employee($north, ['first_name' => 'Alice', 'last_name' => 'Martin']);
            $this->employee($south, ['first_name' => 'Bakary', 'last_name' => 'Koné', 'status' => EmployeeStatus::Inactive]);
            $this->employee($south, ['first_name' => 'Chloé', 'last_name' => '100%']);
            Shift::factory()->create(['employee_id' => $busy, 'site_id' => $north, 'starts_at' => now(), 'ends_at' => now()->addHours(40), 'duration_minutes' => 2160]);
        });
        $this->actingAsRole(Role::Planificateur, $this->a);

        $search = fn (array $query) => array_map(fn (array $row) => trim(strip_tags($row[1])), $this->getJson('/employes/donnees?'.http_build_query($query))->assertOk()->json('data'));

        $this->assertCount(3, $search([]));
        $this->assertSame(['Alice Martin'], $search(['search' => ['value' => 'martin ali']]));
        $this->assertSame(['Chloé 100%'], $search(['search' => ['value' => '%']]));
        $this->assertSame(['Bakary Koné'], $search(['columns' => [5 => ['search' => ['value' => 'Inactif']]]]));
        $this->assertCount(2, $search(['columns' => [2 => ['search' => ['value' => 'Sud']]]]));
        $this->assertSame(['Alice Martin'], $search(['columns' => [7 => ['search' => ['value' => 'Dépassement']]]]));
        $this->assertSame('Alice Martin', $search(['order' => [['column' => 6, 'dir' => 'desc']]])[0]);
        $this->assertCount(1, $search(['start' => 2, 'length' => 2]));
        $this->getJson('/employes/donnees?order[0][dir]=drop')->assertUnprocessable();
    }

    public function test_a_business_needs_a_timezone_and_a_phone_prefix(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $data = ['name' => 'Nouvelle', 'code' => 'NEW', 'is_active' => 1];

        $this->post('/entreprises', $data)->assertSessionHasErrors(['timezone', 'phone_prefix']);
        $this->post('/entreprises', [...$data, 'timezone' => 'Africa/Abidjan', 'phone_prefix' => '+225'])->assertSessionHasNoErrors()->assertRedirect();

        $business = Business::where('code', 'NEW')->sole();
        $this->assertSame([3, 3], $this->inBusiness($business, fn () => [ContractType::count(), ShiftTemplate::count()]));
        $this->assertSame($business->id, session('active_business_id'));
    }

    public function test_settings_change_one_business_and_leave_a_trace(): void
    {
        $values = $this->inBusiness($this->a, fn () => app(SettingsRepository::class)->all());
        $form = [...$values, 'timezone' => 'Europe/Paris', 'max_daily_hours' => '9,5', 'business_id' => $this->a->id];

        $this->actingAsRole(Role::Admin, $this->a)->put('/parametres', $form)->assertSessionHasNoErrors();

        $read = fn () => app(SettingsRepository::class)->float('max_daily_hours');
        $this->assertSame([9.5, 10.0], [$this->inBusiness($this->a, $read), $this->inBusiness($this->b, $read)]);
        $log = AuditLog::where('action', 'settings_updated')->sole();
        $this->assertEquals(['max_daily_hours' => '9.5'], $log->new_values);
    }

    private function employeeData(): array
    {
        return $this->inBusiness($this->a, fn () => [
            'business_id' => $this->a->id,
            'first_name' => 'Alice',
            'last_name' => 'Martin',
            'home_site_id' => (Site::first() ?? Site::factory()->create())->id,
            'contract_type_id' => ContractType::where('name', 'CDI')->sole()->id,
            'start_date' => '2026-01-01',
            'status' => 'active',
        ]);
    }

    private function employee(Site $site, array $attributes = []): Employee
    {
        return Employee::factory()->create([...$attributes, 'home_site_id' => $site->id, 'contract_type_id' => ContractType::where('name', 'CDI')->sole()->id]);
    }
}
