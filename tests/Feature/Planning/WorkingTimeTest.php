<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PlansShifts;
use Tests\TestCase;

/**
 * Quotas et alertes, avec leurs limites exactes. Quota CDI : 35 h par semaine,
 * 151,67 h par mois.
 */
class WorkingTimeTest extends TestCase
{
    use PlansShifts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlanning();
    }

    public function test_exactly_the_quota_has_no_badge_and_one_minute_more_has(): void
    {
        foreach (['05', '06', '07', '08', '09'] as $day) {
            $this->plan("2026-10-{$day}");
        }
        $this->assertSame([], $this->badges());

        $extra = $this->plan('2026-10-10', '08:00', '08:01', 0);
        $this->assertSame(['Dépassement'], $this->badges());

        $this->actingAsRole(Role::Planificateur, $this->business)->post("/planning/affectations/{$extra->id}/annuler", ['business_id' => $this->business->id]);
        $this->assertSame([], $this->badges());
    }

    public function test_an_overrun_is_saved_unless_the_setting_blocks_it(): void
    {
        $this->actingAsRole(Role::Planificateur, $this->business);
        $this->inBusiness($this->business, fn () => $this->employee->update(['weekly_hours_override' => 7]));

        $this->post('/planning/affectations', $this->form())->assertSessionHas('status');
        $this->post('/planning/affectations', $this->form(['days' => ['2026-10-06']]))
            ->assertSessionHas('report', fn (array $report) => str_contains($report['lines'][0], 'Dépassement : 14 / 7') && str_contains($report['lines'][0], 'Semaine 41'));

        $this->set('quota_overrun_blocking', true);
        $this->post('/planning/affectations', $this->form(['days' => ['2026-10-07']]))->assertSessionHasErrors('planning');
    }

    public function test_the_monthly_quota_is_checked_too(): void
    {
        $this->inBusiness($this->business, fn () => $this->employee->update(['monthly_hours_override' => 10]));
        $this->plan('2026-10-05');
        $this->plan('2026-10-13');

        $this->assertSame(['Dépassement'], $this->badges('2026-10-13'));
        $this->actingAsRole(Role::Planificateur, $this->business)->get('/planning?date=2026-10-13')->assertSee('Octobre 2026');
        // Novembre repart de zéro.
        $this->plan('2026-11-10');
        $this->assertSame([], $this->badges('2026-11-10'));
    }

    public function test_the_daily_maximum_is_the_sum_of_the_day(): void
    {
        $this->plan('2026-10-05', '08:00', '13:00', 0);
        $this->plan('2026-10-05', '14:00', '19:00', 0);
        $this->assertSame([], $this->badges());

        $this->plan('2026-10-05', '20:00', '20:30', 0);
        $this->assertSame(['Durée'], $this->badges());
    }

    public function test_rest_is_measured_between_two_days(): void
    {
        $this->plan('2026-10-05', '14:00', '21:00');
        $exact = $this->plan('2026-10-06', '08:00', '12:00', 0);
        $this->assertSame([], $this->badges());

        $this->actingAsRole(Role::Planificateur, $this->business)
            ->put("/planning/affectations/{$exact->id}", $this->form(['days' => ['2026-10-06'], 'starts_at_time' => '07:59', 'ends_at_time' => '12:00', 'break_minutes' => 0]))
            ->assertSessionHas('report', fn (array $report) => str_contains($report['lines'][0], 'Repos : 10') && str_contains($report['lines'][0], 'minimum 11'));
        $this->assertSame(['Repos'], $this->badges());
    }

    public function test_rest_looks_at_the_week_before_and_at_the_next_shift(): void
    {
        $this->plan('2026-10-12', '08:00', '12:00', 0);
        $this->actingAsRole(Role::Planificateur, $this->business);

        // Enregistrée avant l'autre dans le temps : c'est la suivante qui perd son repos.
        $this->post('/planning/affectations', $this->form(['days' => ['2026-10-11'], 'starts_at_time' => '20:00', 'ends_at_time' => '23:00', 'break_minutes' => 0]))
            ->assertSessionHas('report', fn (array $report) => str_contains($report['lines'][0], 'Repos : 9'));
        $this->assertSame([], $this->badges('2026-10-11'));
        $this->assertSame(['Repos'], $this->badges('2026-10-12'));
    }

    public function test_travel_needs_two_sites_the_same_day(): void
    {
        $this->set('travel_min_minutes', 30);
        $this->plan('2026-10-05', '08:00', '12:00', 0);
        $this->plan('2026-10-05', '12:30', '14:00', 0, $this->south);
        $this->assertSame([], $this->badges());

        $this->plan('2026-10-05', '14:29', '15:00', 0);
        $this->assertSame(['Trajet'], $this->badges());
    }

    public function test_a_break_is_required_beyond_the_threshold(): void
    {
        $this->plan('2026-10-05', '08:00', '14:00', 0);
        $this->plan('2026-10-06', '08:00', '14:01', 20);
        $this->assertSame([], $this->badges());

        $this->plan('2026-10-07', '08:00', '14:01', 19);
        $this->assertSame(['Pause'], $this->badges());
    }

    public function test_each_business_applies_its_own_limits(): void
    {
        $this->plan('2026-10-05', '08:00', '17:00', 30);
        $this->assertSame([], $this->badges());

        $this->set('max_daily_hours', 8);

        $this->assertSame(['Durée'], $this->badges());
    }
}
