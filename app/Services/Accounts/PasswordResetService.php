<?php

namespace App\Services\Accounts;

use App\Mail\PasswordResetMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class PasswordResetService
{
    private const MAX_REQUESTS_PER_HOUR = 5;

    public function __construct(
        private readonly BusinessContext $context,
        private readonly AuditLogService $audit,
        private readonly AccountMailer $mailer,
        private readonly AccountService $accounts,
    ) {}

    /**
     * Demande depuis la page de connexion. Renvoie faux si la limite est
     * atteinte ; rien d'autre ne distingue une adresse connue d'une inconnue.
     */
    public function request(string $email): bool
    {
        $key = 'password-reset:'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($key, self::MAX_REQUESTS_PER_HOUR)) {
            return false;
        }

        RateLimiter::hit($key, 3600);

        // Après la réponse : le temps d'envoi ne révèle pas que l'adresse existe.
        defer(function () use ($email): void {
            $user = User::where('email', $email)->where('is_active', true)->whereNotNull('password')->first();

            if ($user === null) {
                return;
            }

            $this->audit->log('reset_requested', $user, user: $user);
            $this->mailer->send($user->email, new PasswordResetMail(config('app.name'), $user->name, $this->link($user), $this->minutes($user)));
        });

        return true;
    }

    /**
     * Lien généré par un responsable, à copier et envoyé si possible.
     *
     * @return array{url: string, sent: bool}
     */
    public function createLink(User $user): array
    {
        $url = $this->link($user);
        $business = $this->context->business();
        $this->audit->log('reset_link_created', $user, business: $business);

        return [
            'url' => $url,
            'sent' => $this->mailer->send($user->email, new PasswordResetMail($business->name, $user->name, $url, $this->minutes($user))),
        ];
    }

    public function isValid(string $email, string $token): bool
    {
        $user = $this->findUser($email);

        return $user !== null && $this->broker($user)->tokenExists($user, $token);
    }

    public function reset(string $email, string $token, string $password): bool
    {
        $user = $this->findUser($email);

        if ($user === null) {
            return false;
        }

        return DB::transaction(function () use ($user, $email, $token, $password): bool {
            User::whereKey($user->id)->lockForUpdate()->first();

            $status = $this->broker($user)->reset(
                ['email' => $email, 'token' => $token, 'password' => $password],
                function (User $user, string $password): void {
                    $user->password = $password;
                    $this->accounts->closeSessions($user);
                    $this->audit->log('password_reset', $user, user: $user);
                },
            );

            return $status === PasswordBroker::PASSWORD_RESET;
        });
    }

    private function findUser(string $email): ?User
    {
        return User::where('email', $email)->where('is_active', true)->whereNotNull('password')->first();
    }

    private function link(User $user): string
    {
        return route('password.define', ['token' => $this->broker($user)->createToken($user), 'email' => $user->email]);
    }

    /**
     * Durée du lien : la plus courte des entreprises de la personne, puisqu'elle
     * n'a pas d'entreprise active quand elle fait sa demande.
     */
    private function minutes(User $user): int
    {
        $minutes = Setting::whereIn('business_id', $user->businesses()->pluck('businesses.id'))
            ->where('key', 'password_reset_minutes')
            ->pluck('value')
            ->min();

        return (int) ($minutes ?? config('planning.settings.password_reset_minutes'));
    }

    private function broker(User $user): PasswordBroker
    {
        config(['auth.passwords.users.expire' => $this->minutes($user)]);

        // Nouveau gestionnaire : l'instance partagée garderait la durée précédente.
        return (new PasswordBrokerManager(app()))->broker('users');
    }
}
