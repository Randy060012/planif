<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Employee;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PlansShifts;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use PlansShifts, RefreshDatabase;

    private Business $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlanning();
        $this->travelTo('2026-10-05 09:00:00');
        $this->other = $this->newBusiness(['name' => 'Autre société']);
        $this->inBusiness($this->other, fn () => Employee::factory()->count(3)->create(['home_site_id' => Site::factory()->create()->id]));

        foreach (['05', '06', '07', '08', '09', '10'] as $day) {
            $this->plan("2026-10-{$day}");
        }
    }

    public function test_figures_are_those_of_the_active_business(): void
    {
        $response = $this->actingAsRole(Role::Planificateur, $this->business)->get('/tableau-de-bord')->assertOk();

        // Six jours de 7 h pour un quota de 35 h : un dépassement.
        $this->assertSame([1, 2, 42 * 60, 1], [$response['employees'], $response['sites'], $response['minutes'], $response['problems']]);
        $this->assertSame([420, 420, 420, 420, 420, 420, 0], array_values($response['days']));
        $this->assertSame(6, $response['drafts']);
        $this->assertSame('1 matin', $response['today'][0]['detail']);
        $response->assertSee("42 / 35\u{00A0}h")->assertSee('Dépassement')->assertDontSee('Autre société')->assertDontSee('Pour démarrer');
    }

    public function test_the_week_can_change(): void
    {
        $response = $this->actingAsRole(Role::Grh, $this->business)->get('/tableau-de-bord?date=2026-10-12')->assertOk();

        $this->assertSame([0, 0], [$response['minutes'], $response['problems']]);
        // Le planning du jour reste celui d'aujourd'hui.
        $this->assertCount(1, $response['today']);
    }

    public function test_only_the_owner_gets_the_consolidated_view(): void
    {
        $home = $this->actingAs($this->author)->get('/choix-entreprise')->assertOk()->assertSee('Autre société');
        $this->assertSame(['employees' => 1, 'sites' => 2, 'minutes' => 42 * 60, 'problems' => 1], $home['figures'][$this->business->id]);
        $this->assertSame(['employees' => 3, 'sites' => 1, 'minutes' => 0, 'problems' => 0], $home['figures'][$this->other->id]);

        $shared = $this->member($this->business, Role::Admin);
        $this->other->users()->attach($shared, ['role' => Role::Admin]);
        $this->assertSame([], $this->actingAs($shared)->get('/choix-entreprise')->assertOk()['figures']);
    }

    public function test_an_empty_business_gets_a_starting_guide(): void
    {
        $empty = $this->newBusiness();

        $this->actingAsRole(Role::Admin, $empty)->get('/tableau-de-bord')->assertOk()->assertSee('Pour démarrer')->assertSee('Rien à traiter');
    }
}
