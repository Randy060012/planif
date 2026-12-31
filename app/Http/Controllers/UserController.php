<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\ChangeRoleRequest;
use App\Http\Requests\InviteUserRequest;
use App\Models\Invitation;
use App\Models\User;
use App\Services\Accounts\AccountService;
use App\Services\Accounts\InvitationService;
use App\Services\Accounts\PasswordResetService;
use App\Services\BusinessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Équipe de l'entreprise active : invitations, rôles et comptes.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly AccountService $accounts,
        private readonly InvitationService $invitations,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('users.index', [
            'users' => $this->context->business()->users()->orderBy('name')->get(),
            'invitations' => Invitation::with('user')
                ->whereNull('accepted_at')
                ->whereHas('user', fn ($users) => $users->whereNull('password'))
                ->latest('id')->get()->unique('user_id'),
            'roles' => $this->roles(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.invite', ['roles' => $this->roles()]);
    }

    public function store(InviteUserRequest $request): RedirectResponse
    {
        $link = $this->invitations->invite($request->validated('name'), $request->validated('email'), $request->role(), $request->user());

        return $this->afterInvitation($link);
    }

    public function resend(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_if($invitation->accepted_at !== null, 404);

        return $this->afterInvitation($this->invitations->resend($invitation, $request->user()));
    }

    public function revoke(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);

        $this->invitations->cancel($invitation);

        return redirect()->route('settings.users.index')->with('status', 'Invitation annulée.');
    }

    public function updateRole(ChangeRoleRequest $request, User $member): RedirectResponse
    {
        abort_if($member->is($request->user()), 403);

        $this->accounts->changeRole($member, $request->role());

        return redirect()->route('settings.users.index')->with('status', "Rôle de {$member->name} enregistré.");
    }

    public function detach(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('update', $member);
        abort_if($member->is($request->user()), 403);

        $this->accounts->detach($member);

        return redirect()->route('settings.users.index')->with('status', "{$member->name} n'a plus accès à cette entreprise.");
    }

    public function updateStatus(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('manageAccount', $member);
        abort_if($member->is($request->user()), 403);

        $this->accounts->setActive($member, ! $member->is_active);

        return redirect()->route('settings.users.index')->with('status', $member->is_active ? 'Compte réactivé.' : 'Compte désactivé, ses sessions sont fermées.');
    }

    public function resetLink(User $member, PasswordResetService $resets): RedirectResponse
    {
        Gate::authorize('manageAccount', $member);
        abort_if($member->password === null || ! $member->is_active, 404);

        return $this->withLink($resets->createLink($member), "Lien de réinitialisation pour {$member->name}.");
    }

    /**
     * @param  array{url: string, sent: bool}|null  $link
     */
    private function afterInvitation(?array $link): RedirectResponse
    {
        return $link === null
            ? redirect()->route('settings.users.index')->with('status', 'Invitation enregistrée.')
            : $this->withLink($link, "Lien d'invitation à transmettre.")->with('status', 'Invitation enregistrée.');
    }

    /**
     * @param  array{url: string, sent: bool}  $link
     */
    private function withLink(array $link, string $label): RedirectResponse
    {
        $response = redirect()->route('settings.users.index')->with('link', ['url' => $link['url'], 'label' => $label]);

        return $link['sent'] ? $response : $response->with('warning', "Aucun e-mail n'est parti : l'envoi n'est pas configuré ou a échoué. Transmettez le lien ci-dessous vous-même.");
    }

    /**
     * @return array<string, string>
     */
    private function roles(): array
    {
        return array_column(array_map(fn (Role $role) => [$role->value, $role->label()], Role::cases()), 1, 0);
    }
}
