<?php

namespace App\Observers;

use App\Enums\EmployeeStatus;
use App\Enums\ShiftStatus;
use App\Models\Business;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Écrit une ligne d'audit à chaque création ou modification d'une donnée suivie.
 */
class AuditObserver
{
    private const IGNORED = ['id', 'business_id', 'created_at', 'updated_at', 'import_id'];

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly BusinessContext $context,
    ) {}

    public function created(Model $model): void
    {
        $this->audit->log('created', $model, new: array_filter($this->values($model, $model->getAttributes()), fn (mixed $value) => $value !== null), business: $this->business($model));
    }

    public function updated(Model $model): void
    {
        $keys = array_diff(array_keys($model->getChanges()), self::IGNORED);

        if ($keys === []) {
            return;
        }

        $old = array_intersect_key($model->getOriginal(), array_flip($keys));

        $this->audit->log(
            $this->action($model, $keys),
            $model,
            old: $this->plain($old),
            new: $this->values($model, Arr::only($model->getAttributes(), $keys)),
            business: $this->business($model),
        );
    }

    public function deleted(Model $model): void
    {
        $this->audit->log('deleted', $model, old: $this->values($model, $model->getAttributes()), business: $this->business($model));
    }

    /**
     * @param  list<string>  $changed
     */
    private function action(Model $model, array $changed): string
    {
        if (in_array('is_active', $changed, true)) {
            return $model->is_active ? 'activated' : 'deactivated';
        }

        if (in_array('status', $changed, true)) {
            return match ($model->status) {
                ShiftStatus::Validated => 'validated',
                ShiftStatus::Cancelled => 'cancelled',
                ShiftStatus::Draft => 'reverted',
                EmployeeStatus::Active => 'activated',
                EmployeeStatus::Inactive => 'deactivated',
                default => 'updated',
            };
        }

        return 'updated';
    }

    /** Les actions sur les entreprises elles-mêmes sont journalisées sans entreprise. */
    private function business(Model $model): ?Business
    {
        return $model instanceof Business ? null : $this->context->business();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function values(Model $model, array $attributes): array
    {
        $keys = array_diff(array_keys($attributes), self::IGNORED);

        return $this->plain(array_combine($keys, array_map(fn (string $key) => $model->getAttribute($key), $keys)));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function plain(array $values): array
    {
        return array_map(fn (mixed $value) => match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format('H:i:s') === '00:00:00' ? $value->format('Y-m-d') : $value->format('Y-m-d H:i'),
            default => $value,
        }, $values);
    }
}
