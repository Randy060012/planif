<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\Business;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use App\Services\Businesses\BusinessService;
use App\Services\SettingsRepository;
use App\Services\WorkingTimeCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Deux entreprises de démonstration, créées par le même service que l'écran de
 * création. Jamais exécuté en production.
 */
class DemoBusinessSeeder extends Seeder
{
    /**
     * Semaine type de chaque employé, dans l'ordre : modèle de créneau par jour,
     * du lundi au dimanche. Le premier dépasse son quota (6 x 7 h = 42 h).
     */
    private const WEEKS = [
        ['Matin', 'Matin', 'Matin', 'Matin', 'Matin', 'Matin', null],
        ['Soir', 'Soir', null, 'Soir', 'Soir', 'Soir', null],
        ['Matin', 'Matin', 'Matin', null, null, 'Matin', 'Matin'],
        ['Nuit', 'Nuit', 'Nuit', 'Nuit', null, null, null],
        [null, null, 'Soir', 'Soir', 'Soir', 'Soir', 'Soir'],
        ['Matin', 'Matin', null, null, 'Matin', null, null],
        ['Soir', 'Soir', 'Soir', 'Soir', 'Soir', null, null],
        ['Matin', 'Matin', 'Matin', 'Matin', 'Matin', null, null],
        [null, null, null, null, 'Nuit', 'Nuit', 'Nuit'],
        ['Matin', null, 'Matin', null, 'Matin', null, null],
    ];

    private const BUSINESSES = [
        [
            'business' => ['name' => 'Hôtel Exemple', 'code' => 'DEMO-HOTEL', 'sector' => 'Hôtellerie', 'timezone' => 'Europe/Paris'],
            'phone_prefix' => '+33',
            'strip_zero' => true,
            'admin' => ['Camille Admin', 'admin.hotel@example.com'],
            'shared_role' => Role::Grh,
            'sites' => [['Site Nord', 'NORD'], ['Site Sud', 'SUD'], ['Site Centre', 'CENTRE']],
            'employees' => ['Alice Martin', 'Bakary Koné', 'Chloé Durand', 'David Traoré', 'Emma Petit', 'Farid Benali', 'Gaëlle Robert', 'Hugo Bernard', 'Inès Moreau', 'Jules Leroy'],
        ],
        [
            'business' => ['name' => 'Sécurité Exemple', 'code' => 'DEMO-SECU', 'sector' => 'Sécurité', 'timezone' => 'Africa/Abidjan'],
            'phone_prefix' => '+225',
            // En Côte d'Ivoire, le 0 fait partie du numéro international.
            'strip_zero' => false,
            'admin' => ['Dominique Admin', 'admin.securite@example.com'],
            'shared_role' => Role::Planificateur,
            'sites' => [['Entrepôt Est', 'EST'], ['Tour Ouest', 'OUEST']],
            'employees' => ['Awa Diallo', 'Boris Lambert', 'Célia Roux', 'Daouda Sylla', 'Élise Fontaine', 'Fatou Camara', 'Gilles Marchand', 'Hawa Touré', 'Ibrahim Keita', 'Jeanne Colin'],
        ],
    ];

    public function run(BusinessService $businesses, BusinessContext $context, WorkingTimeCalculator $calculator): void
    {
        if (app()->isProduction()) {
            return;
        }

        $password = (string) config('planning.seed.demo_password');

        if (mb_strlen($password) < 10) {
            throw new RuntimeException('Renseignez DEMO_PASSWORD (10 caractères minimum) dans le fichier .env, puis relancez la commande.');
        }

        // Rattachée aux deux entreprises avec un rôle différent dans chacune.
        $shared = $this->user('Sacha Partagé', 'rh.partage@example.com', $password);

        foreach (self::BUSINESSES as $demo) {
            if (Business::where('code', $demo['business']['code'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($demo, $password, $shared, $businesses, $context, $calculator): void {
                $business = $businesses->create($demo['business'], $demo['phone_prefix']);
                $admin = $this->user($demo['admin'][0], $demo['admin'][1], $password);
                $business->users()->attach($admin, ['role' => Role::Admin]);
                $business->users()->attach($shared, ['role' => $demo['shared_role']]);

                app(AuditLogService::class)->muted(fn () => $context->runAs($business, function () use ($business, $demo, $admin, $calculator): void {
                    app(SettingsRepository::class)->set('phone_strip_leading_zero', $demo['strip_zero']);
                    $this->shifts($business, $this->employees($business, $demo), $admin, $calculator);
                }));
            });
        }
    }

    private function user(string $name, string $email, string $password): User
    {
        return User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);
    }

    /**
     * @param  array<string, mixed>  $demo
     * @return Collection<int, Employee>
     */
    private function employees(Business $business, array $demo): Collection
    {
        $sites = $business->sites()->createMany(array_map(
            fn (array $site) => ['name' => $site[0], 'code' => $site[1]],
            $demo['sites'],
        ));
        $contracts = $business->contractTypes()->pluck('id', 'name');

        return $business->employees()->createMany(array_map(
            function (string $fullName, int $index) use ($sites, $contracts): array {
                [$firstName, $lastName] = explode(' ', $fullName, 2);

                return [
                    'matricule' => sprintf('EMP-%04d', $index + 1),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'home_site_id' => $sites[$index % $sites->count()]->id,
                    'contract_type_id' => $contracts[match ($index) {
                        5, 9 => 'Stagiaire',
                        1, 6 => 'CDD',
                        default => 'CDI',
                    }],
                    'start_date' => CarbonImmutable::now()->subYear()->startOfYear(),
                ];
            },
            $demo['employees'],
            array_keys($demo['employees']),
        ));
    }

    /**
     * Semaine en cours validée, semaine suivante en brouillon.
     *
     * @param  Collection<int, Employee>  $employees
     */
    private function shifts(Business $business, Collection $employees, User $admin, WorkingTimeCalculator $calculator): void
    {
        $templates = $business->shiftTemplates()->get()->keyBy('name');
        $siteIds = $business->sites()->pluck('id');
        $monday = CarbonImmutable::now($business->timezone)->startOfWeek(CarbonImmutable::MONDAY);

        foreach ($employees->values() as $index => $employee) {
            foreach ([0, 1] as $week) {
                foreach (self::WEEKS[$index] as $day => $templateName) {
                    if ($templateName === null) {
                        continue;
                    }

                    $template = $templates[$templateName];
                    $date = $monday->addDays($week * 7 + $day);
                    $start = $date->setTimeFromTimeString($template->starts_at_time);
                    $end = $date->setTimeFromTimeString($template->ends_at_time);
                    $end = $end->lessThanOrEqualTo($start) ? $end->addDay() : $end;

                    // Le deuxième employé travaille un jour sur un autre site (mobilité).
                    $siteId = $index === 1 && $day === 3
                        ? $siteIds->first(fn (int $id) => $id !== $employee->home_site_id)
                        : $employee->home_site_id;

                    $shift = new Shift([
                        'employee_id' => $employee->id,
                        'site_id' => $siteId,
                        'starts_at' => $start->utc(),
                        'ends_at' => $end->utc(),
                        'break_minutes' => $template->break_minutes,
                        'duration_minutes' => $calculator->minutes($start, $end, $template->break_minutes),
                    ]);
                    $shift->creator()->associate($admin);

                    if ($week === 0) {
                        $shift->status = ShiftStatus::Validated;
                        $shift->validator()->associate($admin);
                        $shift->validated_at = now();
                    }

                    $shift->save();
                }
            }
        }
    }
}
