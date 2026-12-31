<?php

namespace App\View\Composers;

use App\Models\User;
use App\Services\BusinessContext;
use App\Services\Businesses\ActiveBusinessSelector;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu latéral et sélecteur d'entreprise de toutes les pages connectées.
 */
class LayoutComposer
{
    /** Libellé, icône, route, droit nécessaire, préfixe des routes de la rubrique. */
    private const MENU = [
        ['Tableau de bord', 'layout-dashboard', 'dashboard', null, 'dashboard'],
        ['Planning', 'calendar-days', 'planning.index', 'shifts.view', 'planning.'],
        ['Employés', 'users', 'employees.index', 'employees.view', 'employees.'],
        ['Sites', 'map-pin', 'sites.index', 'sites.view', 'sites.'],
        ['Contrats', 'file-text', 'contract-types.index', 'contract_types.view', 'contract-types.'],
        ['Modèles', 'clock', 'shift-templates.index', 'shift_templates.view', 'shift-templates.'],
        ['Import', 'upload', 'imports.index', 'employees.import', 'imports.'],
        ['Rapports', 'chart-column', 'reports.index', 'reports.export', 'reports.'],
        ['Audit', 'history', 'audit.index', 'audit.view', 'audit.'],
        ['Paramètres', 'settings', 'settings.edit', 'settings.manage', 'settings.'],
    ];

    public function __construct(
        private readonly Request $request,
        private readonly BusinessContext $context,
        private readonly ActiveBusinessSelector $selector,
    ) {}

    public function compose(View $view): void
    {
        /** @var User $user */
        $user = $this->request->user();
        $active = $this->context->hasBusiness()
            ? $this->context->business()
            : $this->selector->current($user, $this->request->session());
        $menu = [];

        // Sans contexte (choix de l'entreprise), seul le propriétaire garde un menu.
        if ($active !== null && ($this->context->hasBusiness() || $user->is_owner)) {
            foreach (self::MENU as [$label, $icon, $route, $ability, $prefix]) {
                if (app('router')->has($route) && ($ability === null || $user->can($ability))) {
                    $menu[] = ['label' => $label, 'icon' => $icon, 'url' => route($route), 'current' => $this->request->routeIs($prefix.'*')];
                }
            }
        }

        if ($user->can('businesses.manage')) {
            $menu[] = ['label' => 'Entreprises', 'icon' => 'building-2', 'url' => route('businesses.index'), 'current' => $this->request->routeIs('businesses.*')];
        }

        $view->with([
            'activeBusiness' => $active,
            'availableBusinesses' => $this->selector->available($user),
            'menu' => $menu,
            'menuIsOpen' => $this->request->cookie('menu') === 'large',
            'roleLabel' => $user->is_owner ? 'Propriétaire' : ($this->context->hasBusiness() ? $this->context->roleOf($user)?->label() : null),
            'initials' => collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->join(''),
        ]);
    }
}
