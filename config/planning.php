<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Valeurs de départ des réglages d'une entreprise
    |--------------------------------------------------------------------------
    |
    | Copiées dans la table `settings` à la création de chaque entreprise, puis
    | modifiables entreprise par entreprise. Elles ne supposent aucun pays et ne
    | garantissent pas la conformité au droit local.
    |
    | Le préfixe téléphonique (`phone_prefix`) n'a volontairement aucune valeur
    | ici : il est saisi à la création de l'entreprise.
    |
    */

    'settings' => [
        'quota_overrun_blocking' => false,
        'max_daily_hours' => 10,
        'min_rest_hours' => 11,
        'travel_min_minutes' => 0,
        'break_threshold_hours' => 6,
        'min_break_minutes' => 20,
        // Vrai si le 0 initial d'un numéro local disparaît au format international.
        'phone_strip_leading_zero' => true,
        'matricule_format' => 'EMP-0001',
        'import_max_size_mb' => 5,
        'import_max_rows' => 2000,
        'import_retention_days' => 7,
        'invitation_hours' => 48,
        'password_reset_minutes' => 60,
    ],

    'contract_types' => [
        ['name' => 'Stagiaire', 'weekly_hours' => 20, 'monthly_hours' => 80],
        ['name' => 'CDD', 'weekly_hours' => 35, 'monthly_hours' => 151.67],
        ['name' => 'CDI', 'weekly_hours' => 35, 'monthly_hours' => 151.67],
    ],

    'shift_templates' => [
        ['name' => 'Matin', 'starts_at_time' => '08:00', 'ends_at_time' => '16:00', 'break_minutes' => 60],
        ['name' => 'Soir', 'starts_at_time' => '14:00', 'ends_at_time' => '22:00', 'break_minutes' => 60],
        ['name' => 'Nuit', 'starts_at_time' => '22:00', 'ends_at_time' => '06:00', 'break_minutes' => 30],
    ],

    /*
    | Connexion : nombre d'échecs permis par couple e-mail et adresse IP, puis
    | durée du blocage en secondes.
    */

    'login' => [
        'max_attempts' => 5,
        'lockout_seconds' => 300,
    ],

    /*
    | Comptes créés par les seeders. Les valeurs viennent du fichier .env.
    */

    'seed' => [
        'owner_name' => env('OWNER_NAME', 'Propriétaire'),
        'owner_email' => env('OWNER_EMAIL'),
        'owner_password' => env('OWNER_PASSWORD'),
        'demo_password' => env('DEMO_PASSWORD'),
    ],

];
