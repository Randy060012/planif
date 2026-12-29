<?php

/*
|--------------------------------------------------------------------------
| Matrice des droits (section 4 du cahier des charges)
|--------------------------------------------------------------------------
|
| Action => rôles autorisés dans l'entreprise active. Le propriétaire n'est pas
| listé : il a tous les droits (Gate::before). Une liste vide réserve donc
| l'action au propriétaire. Chaque action est aussi un Gate du même nom.
|
*/

return [
    'businesses.manage' => [],
    'dashboard.consolidated' => [],

    'users.manage' => ['admin'],
    'settings.manage' => ['admin'],

    'sites.view' => ['admin', 'grh', 'planificateur'],
    'sites.manage' => ['admin', 'grh'],
    'contract_types.view' => ['admin', 'grh', 'planificateur'],
    'contract_types.manage' => ['admin', 'grh'],
    'employees.view' => ['admin', 'grh', 'planificateur'],
    'employees.manage' => ['admin', 'grh'],
    'employees.import' => ['admin', 'grh'],

    'shifts.view' => ['admin', 'grh', 'planificateur'],
    'shifts.manage' => ['admin', 'grh', 'planificateur'],
    'shifts.revert_to_draft' => ['admin', 'grh'],
    'shift_templates.view' => ['admin', 'grh', 'planificateur'],
    'shift_templates.manage' => ['admin', 'grh', 'planificateur'],

    'reports.export' => ['admin', 'grh', 'planificateur'],
    'audit.view' => ['admin', 'grh'],
];
