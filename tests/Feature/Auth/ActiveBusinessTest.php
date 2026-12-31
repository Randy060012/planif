<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveBusinessTest extends TestCase
{
    use RefreshDatabase;

    private Business $hotel;

    private Business $security;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hotel = Business::factory()->create(['name' => 'Hôtel A']);
        $this->security = Business::factory()->create(['name' => 'Sécurité B']);
    }

    public function test_a_single_business_is_chosen_automatically(): void
    {
        $this->actingAsRole(Role::Grh, $this->hotel)
            ->get('/tableau-de-bord')
            ->assertOk()
            ->assertSee('Hôtel A')
            ->assertSee('GRH')
            ->assertDontSee('Sécurité B');
    }

    public function test_a_user_of_two_businesses_chooses_then_switches_with_the_role_of_each(): void
    {
        $user = $this->sharedUser();

        $this->actingAs($user)->get('/tableau-de-bord')->assertRedirect('/choix-entreprise');
        $this->get('/choix-entreprise')->assertOk()->assertSee('Hôtel A')->assertSee('Sécurité B');

        $this->post('/choix-entreprise', ['business' => $this->hotel->id])->assertRedirect('/tableau-de-bord');
        $this->get('/tableau-de-bord')->assertSee('Hôtel A')->assertSee('GRH');

        $this->post('/choix-entreprise', ['business' => $this->security->id])->assertRedirect('/tableau-de-bord');
        $this->get('/tableau-de-bord')->assertSee('Sécurité B')->assertSee('Planificateur');
    }

    public function test_the_requested_page_opens_after_the_first_choice_but_not_after_a_switch(): void
    {
        $this->actingAs($this->sharedUser())->get('/tableau-de-bord?page=2')->assertRedirect('/choix-entreprise');
        $this->post('/choix-entreprise', ['business' => $this->hotel->id])->assertRedirect('/tableau-de-bord?page=2');

        $this->withSession(['url.intended' => '/tableau-de-bord?page=3'])
            ->post('/choix-entreprise', ['business' => $this->security->id])
            ->assertRedirect('/tableau-de-bord');
    }

    public function test_an_inaccessible_business_answers_404_like_an_unknown_one(): void
    {
        $this->actingAsRole(Role::Admin, $this->hotel);

        $this->post('/choix-entreprise', ['business' => $this->security->id])->assertNotFound();
        $this->post('/choix-entreprise', ['business' => 999999])->assertNotFound();
        $this->get('/tableau-de-bord')->assertSee('Hôtel A');
    }

    public function test_a_business_forced_into_the_session_or_detached_is_dropped(): void
    {
        $user = $this->sharedUser();
        $this->actingAs($user)->post('/choix-entreprise', ['business' => $this->security->id]);

        $user->businesses()->detach($this->security);

        $this->get('/tableau-de-bord')->assertOk()->assertSee('Hôtel A')->assertDontSee('Sécurité B');
    }

    public function test_the_owner_sees_every_business(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/choix-entreprise')
            ->assertSee('Hôtel A')
            ->assertSee('Sécurité B');

        $this->post('/choix-entreprise', ['business' => $this->security->id]);
        $this->get('/tableau-de-bord')->assertSee('Sécurité B')->assertSee('Propriétaire');
    }

    public function test_a_user_without_business_gets_an_explanation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/tableau-de-bord')->assertRedirect('/choix-entreprise');
        $this->get('/choix-entreprise')->assertOk()->assertSee('rattaché à aucune entreprise');
    }

    public function test_an_inactive_business_stays_readable(): void
    {
        $this->hotel->update(['is_active' => false]);

        $this->actingAsRole(Role::Grh, $this->hotel)
            ->get('/tableau-de-bord')
            ->assertOk()
            ->assertSee('Cette entreprise est désactivée');
    }

    private function sharedUser(): User
    {
        $user = $this->member($this->hotel, Role::Grh);
        $this->security->users()->attach($user, ['role' => Role::Planificateur]);

        return $user;
    }
}
