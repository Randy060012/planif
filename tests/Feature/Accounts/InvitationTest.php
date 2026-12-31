<?php

namespace Tests\Feature\Accounts;

use App\Enums\Role;
use App\Mail\InvitationMail;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array']);
        $this->business = $this->newBusiness();
        $this->admin = $this->member($this->business, Role::Admin);
    }

    public function test_an_invited_person_activates_their_account(): void
    {
        Mail::fake();

        $this->invite('Nina@Example.com')->assertSessionHas('link')->assertSessionMissing('warning');

        $user = User::where('email', 'nina@example.com')->sole();
        $this->assertNull($user->password);
        $this->assertSame(0, $user->businesses()->count());
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail) => $mail->hasTo('nina@example.com'));

        $url = session('link')['url'];
        $this->post('/deconnexion');
        $this->get($url)->assertOk();
        $this->post($url, ['password' => 'un-mot-de-passe', 'password_confirmation' => 'un-mot-de-passe'])->assertRedirect('/connexion');

        $this->assertSame(Role::Grh, $user->fresh()->businesses()->sole()->pivot->role);
        $this->post('/connexion', ['email' => 'nina@example.com', 'password' => 'un-mot-de-passe'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_link_works_once(): void
    {
        $url = $this->link();
        $password = ['password' => 'un-mot-de-passe', 'password_confirmation' => 'un-mot-de-passe'];

        $this->post($url, $password)->assertRedirect('/connexion');
        $this->get($url)->assertStatus(410)->assertSee('Ce lien n’est plus valable');
        $this->post($url, ['password' => 'autre-mot-de-passe', 'password_confirmation' => 'autre-mot-de-passe'])->assertStatus(410);
    }

    public function test_an_expired_link_is_refused(): void
    {
        $url = $this->link();
        $this->travel(48)->hours();
        $this->travel(1)->minutes();

        $this->get($url)->assertStatus(410);
    }

    public function test_a_new_link_replaces_the_previous_one(): void
    {
        $url = $this->link();
        $invitation = $this->inBusiness($this->business, fn () => Invitation::sole());

        $this->actingAs($this->admin)->post("/parametres/utilisateurs/invitations/{$invitation->id}/renvoyer", ['business_id' => $this->business->id])->assertSessionHas('link');
        $replacement = session('link')['url'];

        $this->get($url)->assertStatus(410);
        $this->get($replacement)->assertOk();
    }

    public function test_a_known_user_is_only_attached(): void
    {
        Mail::fake();
        $known = $this->member($this->newBusiness(), Role::Planificateur);

        $this->invite($known->email)->assertSessionHas('status', 'Invitation enregistrée.')->assertSessionMissing('link');

        $this->assertSame(1, User::where('email', $known->email)->count());
        $this->assertSame(Role::Grh, $known->businesses()->find($this->business)->pivot->role);
        Mail::assertNothingSent();
    }

    public function test_the_link_is_shown_when_no_mail_leaves(): void
    {
        config(['mail.default' => 'log']);
        $this->invite('nina@example.com')->assertSessionHas('link')->assertSessionHas('warning');

        config(['mail.default' => 'array']);
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Serveur injoignable'));
        $this->invite('omar@example.com')->assertSessionHas('link')->assertSessionHas('warning');
        $this->followingRedirects()->get('/parametres/utilisateurs')->assertSee('Omar')->assertDontSee('Serveur injoignable');
    }

    public function test_the_token_is_never_stored_in_clear(): void
    {
        $token = basename($this->link());

        $invitation = $this->inBusiness($this->business, fn () => Invitation::sole());
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertStringNotContainsString($token, AuditLog::all()->toJson());
        $this->assertStringNotContainsString($invitation->token_hash, AuditLog::all()->toJson());
    }

    private function invite(string $email)
    {
        return $this->actingAs($this->admin)->post('/parametres/utilisateurs', [
            'business_id' => $this->business->id,
            'name' => ucfirst(strtok($email, '@')),
            'email' => $email,
            'role' => 'grh',
        ]);
    }

    private function link(): string
    {
        $this->invite('nina@example.com');

        return session('link')['url'];
    }
}
