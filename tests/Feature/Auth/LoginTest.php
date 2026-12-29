<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const REFUSED = 'E-mail ou mot de passe incorrect.';

    public function test_a_user_logs_in_and_out(): void
    {
        $user = $this->member(Business::factory()->create(), Role::Grh);

        $this->get('/connexion')->assertOk()->assertSee('Se connecter');
        $sessionId = session()->getId();

        $this->login(strtoupper($user->email))->assertRedirect('/tableau-de-bord');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());

        $this->post('/deconnexion')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_every_refusal_gives_the_same_message(): void
    {
        $active = User::factory()->create();
        $inactive = User::factory()->inactive()->create();
        $pending = User::factory()->pending()->create();

        $this->login($active->email, 'mauvais-mot-de-passe')->assertSessionHasErrors(['email' => self::REFUSED]);
        $this->login('inconnu@example.com')->assertSessionHasErrors(['email' => self::REFUSED]);
        $this->login($inactive->email)->assertSessionHasErrors(['email' => self::REFUSED]);
        $this->login($pending->email)->assertSessionHasErrors(['email' => self::REFUSED]);
        $this->assertGuest();
    }

    public function test_five_failures_block_the_login_temporarily(): void
    {
        $user = $this->member(Business::factory()->create(), Role::Grh);

        foreach (range(1, 5) as $ignored) {
            $this->login($user->email, 'mauvais-mot-de-passe')->assertSessionHasErrors(['email' => self::REFUSED]);
        }

        $this->login($user->email)->assertSessionHasErrors([
            'email' => 'Trop de tentatives de connexion. Réessayez dans 5 minutes.',
        ]);
        $this->assertGuest();

        $this->travel(config('planning.login.lockout_seconds') + 1)->seconds();

        $this->login($user->email)->assertRedirect('/tableau-de-bord');
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_success_resets_the_failure_count(): void
    {
        $user = $this->member(Business::factory()->create(), Role::Grh);

        foreach (range(1, 2) as $ignored) {
            foreach (range(1, 4) as $alsoIgnored) {
                $this->login($user->email, 'mauvais-mot-de-passe');
            }

            $this->login($user->email)->assertRedirect('/tableau-de-bord');
            $this->post('/deconnexion');
        }
    }

    public function test_invalid_input_is_refused_in_french(): void
    {
        $this->post('/connexion', [])->assertSessionHasErrors([
            'email' => 'Saisissez votre adresse e-mail.',
            'password' => 'Saisissez votre mot de passe.',
        ]);
        $this->post('/connexion', ['email' => ['a'], 'password' => ['b']])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_an_account_deactivated_while_logged_in_is_logged_out(): void
    {
        $user = $this->member(Business::factory()->create(), Role::Admin);
        $this->actingAs($user)->get('/tableau-de-bord')->assertOk();

        $user->is_active = false;
        $user->save();

        $this->get('/tableau-de-bord')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_a_guest_returns_to_the_requested_page_after_login(): void
    {
        $user = $this->member(Business::factory()->create(), Role::Admin);

        $this->get('/tableau-de-bord?vue=1')->assertRedirect('/connexion');
        $this->login($user->email)->assertRedirect('/tableau-de-bord?vue=1');
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/connexion')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy');
        $this->get('/inexistante')->assertNotFound()->assertHeader('Content-Security-Policy');
    }

    private function login(string $email, string $password = UserFactory::PASSWORD): TestResponse
    {
        return $this->post('/connexion', ['email' => $email, 'password' => $password]);
    }
}
