<?php

namespace Tests\Feature\Planning;

use App\Enums\EmployeeStatus;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\AuditLog;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Services\Planning\PlanningBoard;
use App\Services\Planning\ShiftCard;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PlansShifts;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use PlansShifts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlanning();
    }

    public function test_a_planner_creates_a_draft_stored_in_utc(): void
    {
        $this->actingAsRole(Role::Planificateur, $this->business)
            ->post('/planning/affectations', $this->form(['notes' => 'Accueil', 'duration_minutes' => 1, 'status' => 'validated']))
            ->assertRedirect(route('planning.index', ['date' => '2026-10-05']))
            ->assertSessionHas('status', 'Affectation enregistrée.');

        $shift = $this->sole();
        $this->assertSame(['2026-10-05 06:00', '2026-10-05 14:00', 420, ShiftStatus::Draft, 'Accueil'], [
            $shift->starts_at->format('Y-m-d H:i'), $shift->ends_at->format('Y-m-d H:i'), $shift->duration_minutes, $shift->status, $shift->notes,
        ]);
        $this->get('/planning?date=2026-10-05')->assertOk()->assertSee('08:00-16:00')->assertDontSee('Mobilité');
    }

    public function test_mobility_is_shown_on_another_site(): void
    {
        $this->plan('2026-10-05', site: $this->south);

        $this->actingAsRole(Role::Planificateur, $this->business)->get('/planning?date=2026-10-07')->assertSee('Mobilité')->assertSee('Site Sud');
    }

    public function test_an_overlap_is_refused_with_its_reason(): void
    {
        $this->plan('2026-10-07');
        $this->actingAsRole(Role::Planificateur, $this->business);

        $this->from('/planning/affectations/creer')
            ->post('/planning/affectations', $this->form(['days' => ['2026-10-07'], 'starts_at_time' => '15:00', 'ends_at_time' => '20:00']))
            ->assertRedirect('/planning/affectations/creer')
            ->assertSessionHasErrors(['planning' => 'Cet employé a déjà une affectation de 08:00 à 16:00 le 07/10 sur Site Nord.']);
        $this->get('/planning/affectations/creer')->assertOk()->assertSee('déjà une affectation')->assertSee('value="15:00"', false);

        // Deux créneaux qui se touchent ne se chevauchent pas.
        $this->post('/planning/affectations', $this->form(['days' => ['2026-10-07'], 'starts_at_time' => '16:00', 'ends_at_time' => '18:00', 'break_minutes' => 0]))->assertSessionHasNoErrors();
        $this->assertSame(2, $this->total());
    }

    public function test_a_night_shift_counts_on_its_first_day(): void
    {
        $this->actingAsRole(Role::Planificateur, $this->business)
            ->post('/planning/affectations', $this->form(['days' => ['2026-10-11'], 'starts_at_time' => '22:00', 'ends_at_time' => '06:00', 'break_minutes' => 30]))
            ->assertSessionHasNoErrors();

        $this->assertSame(450, $this->sole()->duration_minutes);
        $rows = fn (string $day) => $this->inBusiness($this->business, fn () => app(PlanningBoard::class)->rows(Period::week($day, 'Europe/Paris'))->sole()->quota->minutes);
        $this->assertSame([450, 0], [$rows('2026-10-11'), $rows('2026-10-12')]);
        // Le lendemain matin est encore occupé.
        $this->post('/planning/affectations', $this->form(['days' => ['2026-10-12'], 'starts_at_time' => '05:00', 'ends_at_time' => '09:00']))->assertSessionHasErrors('planning');
    }

    public function test_clock_changes_keep_the_local_time_and_the_real_duration(): void
    {
        // Nuit du 24 au 25 octobre 2026 : une heure de plus à Paris.
        $shift = $this->plan('2026-10-24', '22:00', '06:00', 30);

        $this->assertSame(510, $shift->duration_minutes);
        $this->assertSame('06:00', $shift->ends_at->setTimezone('Europe/Paris')->format('H:i'));
    }

    public function test_inactive_or_foreign_records_are_refused(): void
    {
        $foreign = $this->inBusiness($this->newBusiness(), fn () => Site::factory()->create());
        $this->actingAsRole(Role::Admin, $this->business);
        $post = fn (array $values = []) => $this->post('/planning/affectations', $this->form($values));

        $post(['site_id' => $foreign->id])->assertSessionHasErrors('site_id');
        $post(['break_minutes' => 480])->assertSessionHasErrors('planning');

        $this->inBusiness($this->business, fn () => $this->south->update(['is_active' => false]));
        $post(['site_id' => $this->south->id])->assertSessionHasErrors('planning');

        $this->inBusiness($this->business, fn () => $this->employee->update(['start_date' => '2026-10-06', 'end_date' => '2026-10-08']));
        $post(['days' => ['2026-10-05']])->assertSessionHasErrors('planning');
        $post(['days' => ['2026-10-09']])->assertSessionHasErrors('planning');
        $post(['days' => ['2026-10-06']])->assertSessionHasNoErrors();
        $post(['days' => ['2026-10-08']])->assertSessionHasNoErrors();

        $this->inBusiness($this->business, fn () => $this->employee->update(['status' => EmployeeStatus::Inactive]));
        $post(['days' => ['2026-10-07']])->assertSessionHasErrors('planning');
        $this->inBusiness($this->business, fn () => $this->employee->update(['status' => EmployeeStatus::Active]));

        $this->business->update(['is_active' => false]);
        $post(['days' => ['2026-10-07']])->assertSessionHasErrors('planning');
        $this->get('/planning?date=2026-10-07')->assertOk()->assertSee('08:00-16:00');
        $this->assertSame(2, $this->total());
    }

    public function test_an_existing_shift_shows_a_conflict_when_its_site_closes(): void
    {
        $shift = $this->plan('2026-10-05');
        $this->assertSame([], $this->badges());

        $this->inBusiness($this->business, fn () => $this->north->update(['is_active' => false]));

        $this->assertSame(['Conflit'], $this->badges());
        $this->actingAsRole(Role::Admin, $this->business)->post("/planning/affectations/{$shift->id}/valider", ['business_id' => $this->business->id])->assertSessionHasErrors('planning');

        // Passée, elle n'est plus un conflit : le site était ouvert.
        $this->travelTo('2026-10-20 10:00:00');
        $this->assertSame([], $this->badges());
    }

    public function test_the_life_of_a_shift(): void
    {
        $shift = $this->plan('2026-10-05');
        $planner = $this->member($this->business, Role::Planificateur);
        $hr = $this->member($this->business, Role::Grh);
        $payload = ['business_id' => $this->business->id];
        $url = "/planning/affectations/{$shift->id}";

        $this->actingAs($planner)->get($url)->assertOk()->assertSee('Valider')->assertDontSee('Repasser en brouillon');
        $this->post("{$url}/valider", $payload)->assertRedirect();
        $this->assertSame([ShiftStatus::Validated, $planner->id], [$shift->refresh()->status, $shift->validated_by]);

        // Modifier une validée : permis, elle le reste, et l'audit garde l'avant et l'après.
        $this->put($url, $this->form(['ends_at_time' => '17:00']))->assertSessionHasNoErrors();
        $this->assertSame([ShiftStatus::Validated, 480], [$shift->refresh()->status, $shift->duration_minutes]);
        $log = AuditLog::where('entity_type', 'shifts')->where('action', 'updated')->sole();
        $this->assertSame([420, 480], [$log->old_values['duration_minutes'], $log->new_values['duration_minutes']]);

        $this->post("{$url}/brouillon", $payload)->assertForbidden();
        $this->actingAs($hr)->get($url)->assertSee('Repasser en brouillon');
        $this->post("{$url}/brouillon", $payload)->assertRedirect();
        $this->assertSame([ShiftStatus::Draft, null], [$shift->refresh()->status, $shift->validated_by]);

        $this->post("{$url}/annuler", $payload)->assertRedirect();
        $this->assertSame([ShiftStatus::Cancelled, $hr->id], [$shift->refresh()->status, $shift->cancelled_by]);
        $this->get($url)->assertOk()->assertSee('Annulée')->assertDontSee('Enregistrer');

        // Fin de vie : plus aucune action, et le créneau est libre.
        foreach (['valider', 'annuler', 'brouillon'] as $action) {
            $this->post("{$url}/{$action}", $payload)->assertSessionHasErrors('planning');
        }
        $this->put($url, $this->form())->assertSessionHasErrors('planning');
        $this->plan('2026-10-05');

        $this->assertSame(['created', 'validated', 'updated', 'reverted', 'cancelled', 'created'], AuditLog::where('entity_type', 'shifts')->orderBy('id')->pluck('action')->all());
    }

    public function test_a_template_covers_several_days_and_reports_the_refused_one(): void
    {
        $this->plan('2026-10-07');
        $template = $this->inBusiness($this->business, fn () => ShiftTemplate::where('name', 'Matin')->sole());
        $days = ['2026-10-05', '2026-10-06', '2026-10-07', '2026-10-08', '2026-10-09'];

        $this->actingAsRole(Role::Planificateur, $this->business)
            // Les horaires envoyés sont ignorés : ce sont ceux du modèle.
            ->post('/planning/affectations', $this->form(['template_id' => $template->id, 'days' => $days, 'starts_at_time' => '01:00', 'ends_at_time' => '02:00']))
            ->assertSessionHas('report', fn (array $report) => $report['title'] === '4 affectations créées, 1 refusée.' && str_contains($report['lines'][0], 'déjà une affectation'));

        $this->assertSame(5, $this->total());
        $this->inBusiness($this->business, fn () => $this->assertSame(0, Shift::where('duration_minutes', '!=', 420)->count()));
        $this->followingRedirects()->get('/planning?date=2026-10-05')->assertOk();
    }

    public function test_a_template_of_another_business_is_unusable(): void
    {
        $foreign = $this->inBusiness($this->newBusiness(), fn () => ShiftTemplate::factory()->create(['name' => 'Ailleurs']));

        $this->actingAsRole(Role::Planificateur, $this->business)->post('/planning/affectations', $this->form(['template_id' => $foreign->id]))->assertSessionHasErrors('template_id');
        $this->get('/planning/affectations/creer')->assertDontSee('Ailleurs');
        $this->get('/modeles-creneaux')->assertDontSee('Ailleurs');
    }

    public function test_copying_a_week_reports_what_cannot_be_copied(): void
    {
        $second = $this->inBusiness($this->business, fn () => $this->newEmployee(['last_name' => 'Zola', 'end_date' => '2026-10-13']));
        $validated = $this->plan('2026-10-05');
        $this->plan('2026-10-06');
        $this->plan('2026-10-07', employee: $second);
        $this->plan('2026-10-08', site: $this->south);
        $cancelled = $this->plan('2026-10-09');
        $payload = ['business_id' => $this->business->id];
        $this->actingAsRole(Role::Planificateur, $this->business)->post("/planning/affectations/{$validated->id}/valider", $payload);
        $this->post("/planning/affectations/{$cancelled->id}/annuler", $payload);
        // Occupe déjà le mardi suivant.
        $this->plan('2026-10-13', '10:00', '12:00', 0);

        $scope = ['portee' => 'semaine', 'source' => '2026-10-06', 'cible' => '2026-10-14'];
        $this->get('/planning/dupliquer?'.http_build_query($scope))->assertOk()->assertSee('Copier 4 affectations');
        $this->assertSame(6, $this->total());

        $this->post('/planning/dupliquer', [...$payload, ...$scope])->assertSessionHas('report', fn (array $report) => $report['title'] === '2 affectations copiées, 2 refusées.'
            && str_contains(implode(' ', $report['lines']), 'déjà une affectation')
            && str_contains(implode(' ', $report['lines']), "s'est terminé le 13/10/2026"));

        $this->inBusiness($this->business, function (): void {
            $copy = Shift::where('starts_at', '2026-10-12 06:00:00')->sole();
            $this->assertSame([ShiftStatus::Draft, null], [$copy->status, $copy->validated_by]);
            $this->assertSame($this->south->id, Shift::where('starts_at', '2026-10-15 06:00:00')->sole()->site_id);
        });

        // Recommencer ne double rien.
        $this->post('/planning/dupliquer', [...$payload, ...$scope])->assertSessionHas('report', fn (array $report) => str_starts_with($report['title'], '0 affectation copiée, 4 refusées'));
    }

    public function test_copying_one_site_one_day_or_one_shift(): void
    {
        $first = $this->plan('2026-10-05');
        $this->plan('2026-10-05', '18:00', '20:00', 0, $this->south);
        $this->plan('2026-10-06', site: $this->south);
        $this->actingAsRole(Role::Planificateur, $this->business);
        $copy = function (array $scope): int {
            $before = $this->total();
            $this->post('/planning/dupliquer', ['business_id' => $this->business->id, ...$scope])->assertSessionHasNoErrors();

            return $this->total() - $before;
        };

        $this->assertSame(2, $copy(['portee' => 'jour', 'employe' => $this->employee->id, 'source' => '2026-10-05', 'cible' => '2026-10-08']));
        $this->assertSame(1, $copy(['portee' => 'affectation', 'affectation' => $first->id, 'cible' => '2026-10-09']));
        $this->assertSame(3, $copy(['portee' => 'semaine', 'site' => $this->south->id, 'source' => '2026-10-05', 'cible' => '2026-10-19']));
        $this->post('/planning/dupliquer', ['business_id' => $this->business->id, 'portee' => 'semaine', 'source' => '2026-10-05', 'cible' => '2026-10-07'])->assertSessionHasErrors('cible');
    }

    public function test_a_copy_across_a_clock_change_keeps_its_local_time(): void
    {
        $this->plan('2026-10-19');
        $this->actingAsRole(Role::Planificateur, $this->business)->post('/planning/dupliquer', ['business_id' => $this->business->id, 'portee' => 'semaine', 'source' => '2026-10-19', 'cible' => '2026-10-26']);

        $this->inBusiness($this->business, fn () => $this->assertTrue(Shift::where('starts_at', '2026-10-26 07:00:00')->exists()));
    }

    public function test_the_month_view_filters_by_site_and_employee(): void
    {
        $second = $this->inBusiness($this->business, fn () => $this->newEmployee(['first_name' => 'Zoé', 'last_name' => 'Zola']));
        $this->plan('2026-10-05');
        $this->plan('2026-10-05', site: $this->south, employee: $second);
        $this->actingAsRole(Role::Planificateur, $this->business);
        $count = fn (string $query) => $this->get("/planning?vue=mois&date=2026-10-05&jour=2026-10-05{$query}")->assertOk()->viewData('days')->flatten(1)->map(fn (ShiftCard $card) => $card->employee->id)->all();

        $this->assertCount(2, $count(''));
        $this->assertSame([$second->id], $count("&site={$this->south->id}"));
        $this->assertSame([$this->employee->id], $count("&employe={$this->employee->id}"));
        $this->assertSame([], $count('&statut=annulee'));
        $this->get('/planning?vue=mois&date=nimporte&site=abc')->assertOk();
    }

    public function test_the_preview_applies_the_same_checks_without_saving(): void
    {
        $this->plan('2026-10-05');
        $this->actingAsRole(Role::Planificateur, $this->business);
        $query = ['employee_id' => $this->employee->id, 'site_id' => $this->north->id, 'week' => '2026-10-05', 'days' => ['2026-10-05', '2026-10-06'], 'starts_at_time' => '15:00', 'ends_at_time' => '23:30', 'break_minutes' => 60];

        $this->get('/planning/affectations/apercu?'.http_build_query($query))->assertOk()->assertSee('22 / 35')->assertSee('déjà une affectation')->assertSee('Occupé')->assertDontSee('<html', false);
        $this->get('/planning/affectations/apercu')->assertOk();
        $this->assertSame(1, $this->total());
    }

    private function sole(): Shift
    {
        return $this->inBusiness($this->business, fn () => Shift::sole());
    }

    private function total(): int
    {
        return $this->inBusiness($this->business, fn () => Shift::count());
    }
}
