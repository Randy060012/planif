<?php

namespace Tests\Feature\Accounts;

use App\Enums\Role;
use App\Mail\PasswordResetMail;
use App\Models\Business;
use App\Models\Session;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = ['password' => 'nouveau-secret', 'password_confirmation' => 'nouveau-secret'];

    private Business $business;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array']);
        Mail::fake();
        $this->withoutDefer();
        $this->business = $this->newBusiness();
        $this->user = $this->member($this->business, Role::Grh);
    }

    public function test_the_answer_is_the_same_for_a_known_and_an_unknown_address(): void
    {
        $known = $this->from('/mot-de-passe-oublie')->post('/mot-de-passe-oublie', ['email' => $this->user->email]);
        $notice = session('notice');
        $unknown = $this->from('/mot-de-passe-oublie')->post('/mot-de-passe-oublie', ['email' => 'inconnu@example.com']);

        $this->assertNotEmpty($notice);
        $this->assertSame($notice, session('notice'));
        $this->assertSame($known->headers->get('Location'), $unknown->headers->get('Location'));
        Mail::assertSentCount(1);
        Mail::assertSent(PasswordResetMail::class, fn (PasswordResetMail $mail) => $mail->hasTo($this->user->email));
    }

    public function test_five_requests_per_hour_are_allowed(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/mot-de-passe-oublie', ['email' => $this->user->email])->assertSessionHas('notice');
        }

        $this->post('/mot-de-passe-oublie', ['email' => $this->user->email])->assertSessionHasErrors('email');
        $this->post('/mot-de-passe-oublie', ['email' => 'autre@example.com'])->assertSessionHasNoErrors();
        $this->travel(61)->minutes();
        $this->post('/mot-de-passe-oublie', ['email' => $this->user->email])->assertSessionHasNoErrors();
    }

    public function test_a_reset_closes_every_session_and_the_link_works_once(): void
    {
        $url = $this->link();
        $session = new Session;
        $session->forceFill(['id' => 'autre-poste', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time()])->save();
        $remember = $this->user->remember_token;

        $this->get($url)->assertOk();
        $this->post($url, [...self::NEW, 'email' => $this->user->email])->assertRedirect('/connexion');

        $this->assertDatabaseMissing('sessions', ['id' => 'autre-poste']);
        $this->assertNotSame($remember, $this->user->fresh()->remember_token);
        $this->get($url)->assertStatus(410);
        $this->post($url, [...self::NEW, 'email' => $this->user->email])->assertStatus(410);
        $this->post('/connexion', ['email' => $this->user->email, 'password' => self::NEW['password']]);
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_an_expired_link_is_refused(): void
    {
        $url = $this->link();
        $this->travel(61)->minutes();

        $this->get($url)->assertStatus(410);
        $this->post($url, [...self::NEW, 'email' => $this->user->email])->assertStatus(410);
    }

    public function test_an_admin_cannot_reset_someone_who_also_works_elsewhere(): void
    {
        $admin = $this->member($this->business, Role::Admin);
        $this->newBusiness()->users()->attach($this->user, ['role' => Role::Grh]);
        $payload = ['business_id' => $this->business->id];

        $this->actingAs($admin)->post("/parametres/utilisateurs/{$this->user->id}/lien", $payload)->assertForbidden();
        $this->put("/parametres/utilisateurs/{$this->user->id}/statut", $payload)->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())
            ->withSession(['active_business_id' => $this->business->id])
            ->post("/parametres/utilisateurs/{$this->user->id}/lien", $payload)
            ->assertSessionHas('link');
    }

    public function test_an_admin_manages_their_own_team_only(): void
    {
        $admin = $this->member($this->business, Role::Admin);
        $stranger = $this->member($this->newBusiness(), Role::Grh);
        $payload = ['business_id' => $this->business->id];

        $this->actingAs($admin)->put("/parametres/utilisateurs/{$stranger->id}/role", [...$payload, 'role' => 'admin'])->assertNotFound();
        $this->put("/parametres/utilisateurs/{$this->user->id}/role", [...$payload, 'role' => 'planificateur'])->assertRedirect();
        $this->assertSame(Role::Planificateur, $this->user->businesses()->sole()->pivot->role);
        $this->put("/parametres/utilisateurs/{$admin->id}/role", [...$payload, 'role' => 'grh'])->assertForbidden();

        $this->put("/parametres/utilisateurs/{$this->user->id}/statut", $payload)->assertRedirect();
        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => $this->user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    private function link(): string
    {
        $admin = $this->member($this->business, Role::Admin);
        $this->actingAs($admin)->post("/parametres/utilisateurs/{$this->user->id}/lien", ['business_id' => $this->business->id]);
        $url = session('link')['url'];
        $this->post('/deconnexion');

        return $url;
    }
}
