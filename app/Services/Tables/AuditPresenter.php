<?php

namespace App\Services\Tables;

use App\Enums\EmployeeStatus;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Import;
use App\Models\Invitation;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Models\User;
use App\Services\BusinessContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Traduit les lignes du journal en français lisible. Les noms sont lus en une
 * requête par sorte d'objet, pour toute la page.
 */
class AuditPresenter
{
    public const ACTIONS = [
        'created' => 'Création',
        'updated' => 'Modification',
        'activated' => 'Activation',
        'deactivated' => 'Désactivation',
        'deleted' => 'Suppression',
        'validated' => 'Validation',
        'reverted' => 'Retour en brouillon',
        'cancelled' => 'Annulation',
        'exported' => 'Export',
        'imported' => 'Import',
        'import_undone' => 'Import annulé',
        'invited' => 'Invitation',
        'invitation_cancelled' => 'Invitation annulée',
        'accepted' => 'Invitation acceptée',
        'attached' => 'Rattachement',
        'detached' => 'Retrait',
        'reset_link_created' => 'Lien de réinitialisation',
        'settings_updated' => 'Paramètres modifiés',
    ];

    public const ENTITIES = [
        'shifts' => 'Affectation',
        'employees' => 'Employé',
        'sites' => 'Site',
        'contract_types' => 'Contrat',
        'shift_templates' => 'Modèle',
        'imports' => 'Import',
        'invitations' => 'Invitation',
        'users' => 'Utilisateur',
        'businesses' => 'Entreprise',
    ];

    private const MOMENTS = ['starts_at', 'ends_at', 'validated_at', 'cancelled_at'];

    /** Répétés ailleurs sur la ligne, ou sans intérêt pour la lecture. */
    private const HIDDEN = ['created_by', 'validated_by', 'cancelled_by', 'validated_at', 'cancelled_at'];

    /** @var array<string, array<int, string>> */
    private array $names = [];

    public function __construct(private readonly BusinessContext $context) {}

    /**
     * @param  Collection<int, AuditLog>  $logs
     */
    public function load(Collection $logs): void
    {
        $ids = fn (string $type) => $logs->where('entity_type', $type)->pluck('entity_id')->filter()->unique();
        $person = fn (Employee $employee) => "{$employee->first_name} {$employee->last_name}";

        $employeeIds = $ids('employees')->merge($logs->flatMap(fn (AuditLog $log) => [$log->old_values['employee_id'] ?? null, $log->new_values['employee_id'] ?? null])->filter())->unique();

        $this->names = [
            'employees' => Employee::whereKey($employeeIds)->get()->mapWithKeys(fn (Employee $employee) => [$employee->id => $person($employee)])->all(),
            'shifts' => Shift::with('employee')->whereKey($ids('shifts'))->get()->mapWithKeys(fn (Shift $shift) => [$shift->id => $person($shift->employee).', '.$shift->starts_at->setTimezone($this->context->business()->timezone)->format('d/m H:i')])->all(),
            'sites' => Site::pluck('name', 'id')->all(),
            'contract_types' => ContractType::pluck('name', 'id')->all(),
            'shift_templates' => ShiftTemplate::pluck('name', 'id')->all(),
            'imports' => Import::whereKey($ids('imports'))->pluck('original_name', 'id')->all(),
            'invitations' => Invitation::whereKey($ids('invitations'))->pluck('email', 'id')->all(),
            'users' => User::whereKey($ids('users'))->pluck('name', 'id')->all(),
            'businesses' => Business::whereKey($ids('businesses'))->pluck('name', 'id')->all(),
        ];
    }

    public function action(AuditLog $log): string
    {
        return self::ACTIONS[$log->action] ?? $log->action;
    }

    public function entity(AuditLog $log): string
    {
        return $log->action === 'exported' ? 'Planning' : (self::ENTITIES[$log->entity_type] ?? $log->entity_type);
    }

    public function subject(AuditLog $log): string
    {
        if ($log->action === 'exported') {
            return ($log->new_values['scope'] ?? '').', '.($log->new_values['period'] ?? '');
        }

        $values = [...($log->old_values ?? []), ...($log->new_values ?? [])];

        return $this->names[$log->entity_type][$log->entity_id]
            ?? $values['name'] ?? $values['email']
            ?? (isset($values['last_name']) ? trim(($values['first_name'] ?? '').' '.$values['last_name']) : "n° {$log->entity_id}");
    }

    /**
     * « Statut : Brouillon → Validée ».
     *
     * @return list<string>
     */
    public function changes(AuditLog $log, string $timezone): array
    {
        if ($log->action === 'exported') {
            return [(string) ($log->new_values['format'] ?? '')];
        }

        $lines = [];

        foreach (array_unique([...array_keys($log->old_values ?? []), ...array_keys($log->new_values ?? [])]) as $key) {
            if (in_array($key, self::HIDDEN, true)) {
                continue;
            }

            $old = $this->value($key, $log->old_values[$key] ?? null, $timezone);
            $new = $this->value($key, $log->new_values[$key] ?? null, $timezone);

            $lines[] = $this->label($key).' : '.match (true) {
                $log->old_values === null || ! array_key_exists($key, $log->old_values) => $new,
                $log->new_values === null || ! array_key_exists($key, $log->new_values) => $old,
                default => "{$old} → {$new}",
            };
        }

        return $lines;
    }

    private function label(string $key): string
    {
        $extra = [
            'starts_at' => 'début', 'ends_at' => 'fin', 'duration_minutes' => 'durée (min)', 'quota_overrun_blocking' => 'dépassement bloquant',
            'phone_strip_leading_zero' => '0 initial retiré', 'created_count' => 'créés', 'updated_count' => 'mis à jour', 'skipped_count' => 'ignorés',
            'error_count' => 'erreurs', 'kept' => 'conservés', 'deleted' => 'supprimés', 'restored' => 'rétablis', 'file' => 'fichier',
        ];

        return mb_convert_case(mb_substr($label = $extra[$key] ?? trans("validation.attributes.{$key}"), 0, 1), MB_CASE_UPPER).mb_substr($label, 1);
    }

    private function value(string $key, mixed $value, string $timezone): string
    {
        return match (true) {
            $value === null || $value === '' => 'vide',
            in_array($key, self::MOMENTS, true) => CarbonImmutable::parse($value, 'UTC')->setTimezone($timezone)->format('d/m/Y H:i'),
            in_array($key, ['start_date', 'end_date'], true) => CarbonImmutable::parse($value)->format('d/m/Y'),
            in_array($key, ['site_id', 'home_site_id'], true) => $this->names['sites'][$value] ?? "n° {$value}",
            $key === 'contract_type_id' => $this->names['contract_types'][$value] ?? "n° {$value}",
            $key === 'employee_id' => $this->names['employees'][$value] ?? "n° {$value}",
            $key === 'role' => Role::tryFrom((string) $value)?->label() ?? (string) $value,
            $key === 'status' => ShiftStatus::tryFrom((string) $value)?->label() ?? match (EmployeeStatus::tryFrom((string) $value)) {
                EmployeeStatus::Active => 'Actif',
                EmployeeStatus::Inactive => 'Inactif',
                default => (string) $value,
            },
            $key === 'is_active' => $value ? 'Actif' : 'Inactif',
            in_array($key, ['quota_overrun_blocking', 'phone_strip_leading_zero'], true) => $value ? 'Oui' : 'Non',
            is_array($value) => implode(', ', array_map('strval', $value)),
            default => (string) $value,
        };
    }
}
