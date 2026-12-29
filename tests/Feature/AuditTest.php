<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PlansShifts;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use PlansShifts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlanning();
    }

    public function test_rights(): void
    {
        foreach (['/audit', '/audit/donnees'] as $page) {
            $this->actingAsRole(Role::Admin, $this->business)->get($page)->assertOk();
            $this->actingAsRole(Role::Grh, $this->business)->get($page)->assertOk();
            $this->actingAsRole(Role::Planificateur, $this->business)->get($page)->assertForbidden();
        }
    }

    public function test_a_shift_history_is_readable(): void
    {
        $shift = $this->plan('2026-10-05');
        $user = $this->member($this->business, Role::Grh);
        $this->actingAs($user)->post("/planning/affectations/{$shift->id}/valider", ['business_id' => $this->business->id])->assertRedirect();

        $row = $this->table(['columns' => [2 => ['search' => ['value' => 'Validation']]]])['data'][0];

        // 10 h UTC, 12 h à Paris.
        $this->assertSame('01/10/2026 12:00', $row[0]);
        $this->assertSame([e($user->name), 'Validation', 'Affectation'], array_slice($row, 1, 3));
        $this->assertStringContainsString('05/10 08:00', $row[4]);
        $this->assertSame('Statut : Brouillon → Validée', $row[5]);
    }

    public function test_another_business_and_the_owner_actions_stay_hidden(): void
    {
        $other = $this->newBusiness(['name' => 'Autre']);
        $this->inBusiness($other, fn () => Site::factory()->create(['name' => 'Site Secret']));
        $this->actingAs($this->author);
        $this->business->update(['sector' => 'Hôtellerie nouvelle']);

        $this->actingAsRole(Role::Admin, $this->business);
        $this->assertSame(0, $this->table(['search' => ['value' => 'Secret']])['recordsFiltered']);
        $this->assertSame(0, $this->table(['search' => ['value' => 'nouvelle']])['recordsFiltered']);

        $this->actingAs($this->author)->withSession([])->post('/choix-entreprise', ['business' => $this->business->id]);
        $this->assertSame(1, $this->table(['search' => ['value' => 'nouvelle']])['recordsFiltered']);
        $this->assertSame(0, $this->table(['search' => ['value' => 'Secret']])['recordsFiltered']);
    }

    public function test_values_are_escaped_and_the_page_size_is_capped(): void
    {
        $this->inBusiness($this->business, function (): void {
            $this->north->update(['name' => '<script>x</script>']);
            Site::factory()->count(60)->create();
        });
        $this->actingAsRole(Role::Admin, $this->business);

        $this->assertStringNotContainsString('<script>', json_encode($this->table(['search' => ['value' => 'script']])['data'], JSON_UNESCAPED_SLASHES));
        $this->assertCount(50, $this->table(['length' => 5000])['data']);
    }

    public function test_the_log_cannot_be_changed(): void
    {
        $this->actingAsRole(Role::Admin, $this->business);
        $id = AuditLog::first()->id;

        foreach (['put', 'delete', 'post'] as $method) {
            $this->assertContains($this->{$method}("/audit/{$id}", ['business_id' => $this->business->id])->status(), [404, 405]);
        }
    }

    private function table(array $query = []): array
    {
        return $this->getJson('/audit/donnees?'.http_build_query($query))->assertOk()->json();
    }
}
