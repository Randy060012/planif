<?php

namespace App\Services\Accounts;

use App\Enums\Role;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use App\Services\SettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationService
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly SettingsRepository $settings,
        private readonly AuditLogService $audit,
        private readonly AccountMailer $mailer,
        private readonly AccountService $accounts,
    ) {}

    /**
     * Invite une personne dans l'entreprise active. Un compte déjà activé est
     * seulement rattaché ; sinon un lien est créé et renvoyé.
     *
     * @return array{url: string, sent: bool}|null null quand aucun lien n'est nécessaire
     */
    public function invite(string $name, string $email, Role $role, User $by): ?array
    {
        return DB::transaction(function () use ($name, $email, $role, $by): ?array {
            $user = User::where('email', $email)->lockForUpdate()->first()
                ?? User::create(['name' => $name, 'email' => $email]);

            if ($user->password !== null) {
                $this->accounts->attach($user, $role);

                return null;
            }

            return $this->issue($user, $role, $by);
        });
    }

    /**
     * Nouveau lien pour une invitation perdue ou expirée ; l'ancien ne marche plus.
     *
     * @return array{url: string, sent: bool}|null
     */
    public function resend(Invitation $invitation, User $by): ?array
    {
        return $this->invite($invitation->user->name, $invitation->email, $invitation->role, $by);
    }

    /**
     * Invitation utilisable, cherchée avant toute connexion : l'entreprise vient
     * du jeton lui-même.
     */
    public function findValid(string $token): ?Invitation
    {
        $hash = hash('sha256', $token);
        $invitation = Invitation::withoutGlobalScopes()->with(['user', 'business'])->where('token_hash', $hash)->first();

        return $invitation !== null
            && hash_equals($invitation->token_hash, $hash)
            && $invitation->accepted_at === null
            && $invitation->expires_at->isFuture()
            && $invitation->user->password === null
                ? $invitation
                : null;
    }

    /**
     * Active le compte et le rattache. Renvoie faux si le lien vient d'être utilisé.
     */
    public function accept(string $token, string $password): bool
    {
        $invitation = $this->findValid($token);

        if ($invitation === null) {
            return false;
        }

        return $this->context->runAs($invitation->business, fn (): bool => DB::transaction(function () use ($token, $invitation, $password): bool {
            $user = User::whereKey($invitation->user_id)->lockForUpdate()->firstOrFail();

            // Relu sous verrou : deux envois du même formulaire n'activent qu'une fois.
            if ($user->password !== null || $this->findValid($token) === null) {
                return false;
            }

            $user->password = $password;
            $user->is_active = true;
            $user->save();

            $invitation->accepted_at = now();
            $invitation->save();

            $this->accounts->attach($user, $invitation->role, $user);
            $this->audit->log('accepted', $invitation, new: ['email' => $user->email, 'role' => $invitation->role->value], business: $this->context->business(), user: $user);

            return true;
        }));
    }

    /**
     * @return array{url: string, sent: bool}
     */
    private function issue(User $user, Role $role, User $by): array
    {
        $this->revoke($user);

        $token = Str::random(64);
        $hours = $this->settings->integer('invitation_hours');
        $business = $this->context->business();

        $invitation = new Invitation(['email' => $user->email, 'expires_at' => now()->addHours($hours)]);
        $invitation->role = $role;
        $invitation->token_hash = hash('sha256', $token);
        $invitation->user()->associate($user);
        $invitation->inviter()->associate($by);
        $invitation->save();

        $this->audit->log('invited', $invitation, new: ['email' => $user->email, 'role' => $role->value], business: $business);

        $url = route('password.define', $token);

        return [
            'url' => $url,
            'sent' => $this->mailer->send($user->email, new InvitationMail($business->name, $user->name, $url, $hours)),
        ];
    }

    public function cancel(Invitation $invitation): void
    {
        // Toutes celles de la personne dans l'entreprise, y compris déjà remplacées.
        Invitation::where('user_id', $invitation->user_id)->whereNull('accepted_at')->delete();
        $this->audit->log('invitation_cancelled', $invitation, old: ['email' => $invitation->email], business: $this->context->business());
    }

    /** Rend inutilisables les liens précédents de cette personne dans l'entreprise. */
    private function revoke(User $user): void
    {
        Invitation::where('user_id', $user->id)->whereNull('accepted_at')->where('expires_at', '>', now())->update(['expires_at' => now()]);
    }
}
