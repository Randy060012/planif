<?php

namespace App\Services\Tables;

use App\Http\Requests\TableRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Models\User;
use App\Services\BusinessContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Journal d'audit de l'entreprise active, en lecture seule. AuditLog n'a pas de
 * scope global : le filtre par entreprise est posé ici, une seule fois.
 */
class AuditTable
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly AuditPresenter $presenter,
    ) {}

    /**
     * Les actions sur l'entreprise elle-même n'ont pas d'entreprise active ;
     * seul le propriétaire les voit.
     *
     * @return Builder<AuditLog>
     */
    public function query(User $user): Builder
    {
        $id = $this->context->id();

        return AuditLog::query()->where(fn (Builder $logs) => $logs
            ->where('business_id', $id)
            ->when($user->is_owner, fn (Builder $query) => $query->orWhere(fn (Builder $own) => $own
                ->whereNull('business_id')
                ->where('entity_type', 'businesses')
                ->where('entity_id', $id))));
    }

    /**
     * @return array<string, mixed>
     */
    public function data(TableRequest $request): array
    {
        $query = $this->query($request->user());
        $total = (clone $query)->count();

        foreach ($request->terms() as $term) {
            $this->search($query, $term);
        }

        if ($user = $request->filter(1)) {
            $query->whereHas('user', fn (Builder $users) => $users->where('name', $user));
        }

        if ($action = $request->filter(2)) {
            $query->whereIn('action', array_keys(AuditPresenter::ACTIONS, $action, true));
        }

        if ($entity = $request->filter(3)) {
            $entity === 'Planning'
                ? $query->where('action', 'exported')
                : $query->where('action', '!=', 'exported')->whereIn('entity_type', array_keys(AuditPresenter::ENTITIES, $entity, true));
        }

        $filtered = (clone $query)->count();
        $direction = $request->sortColumn() === 0 ? $request->sortDirection() : 'desc';

        $logs = $query->with('user')->orderBy('id', $direction)->offset($request->offset())->limit($request->limit())->get();
        $this->presenter->load($logs);
        $timezone = $this->context->business()->timezone;

        return [
            'draw' => $request->integer('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $logs->map(fn (AuditLog $log) => array_map(fn (string $value) => e($value), [
                $log->created_at->setTimezone($timezone)->format('d/m/Y H:i'),
                $log->user->name ?? 'Système',
                $this->presenter->action($log),
                $this->presenter->entity($log),
                $this->presenter->subject($log),
                implode(' ; ', $this->presenter->changes($log, $timezone)),
                (string) $log->ip_address,
            ]))->all(),
        ];
    }

    /** Un mot trouve l'auteur, l'employé, le site, l'affectation d'un employé ou une valeur notée. */
    private function search(Builder $query, string $term): void
    {
        $people = fn () => Employee::select('id')->where(fn (Builder $employees) => $employees
            ->where('last_name', 'like', $term)->orWhere('first_name', 'like', $term)->orWhere('matricule', 'like', $term));

        $query->where(fn (Builder $match) => $match
            ->whereHas('user', fn (Builder $users) => $users->where('name', 'like', $term))
            ->orWhere(fn (Builder $logs) => $logs->where('entity_type', 'employees')->whereIn('entity_id', $people()))
            ->orWhere(fn (Builder $logs) => $logs->where('entity_type', 'shifts')->whereIn('entity_id', Shift::select('id')->whereIn('employee_id', $people())))
            ->orWhere(fn (Builder $logs) => $logs->where('entity_type', 'sites')->whereIn('entity_id', Site::select('id')->where('name', 'like', $term)))
            ->orWhere('new_values', 'like', $term)
            ->orWhere('old_values', 'like', $term));
    }
}
