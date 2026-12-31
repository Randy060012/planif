{{-- Une cellule de la table des employés (voir EmployeeTable). --}}
@switch($cell)
    @case('matricule'){{ $employee->matricule }}@break
    @case('name')<a href="{{ route('employees.show', $employee) }}"><b>{{ $employee->first_name }} {{ $employee->last_name }}</b></a>@break
    @case('site'){{ $employee->homeSite->name }}@break
    @case('contract'){{ $employee->contractType->name }}@break
    @case('phone'){{ $employee->phone }}@break
    @case('status')<x-active-badge :active="$employee->status === App\Enums\EmployeeStatus::Active" />@break
    @case('hours'){{ App\Support\Format::number($minutes / 60) }} / {{ App\Support\Format::number($employee->weeklyQuota()) }} h @break
    @case('alert')@if ($minutes > round($employee->weeklyQuota() * 60))<x-badge kind="danger" symbol="■">Dépassement</x-badge>@endif @break
    @case('actions')@can('update', $employee)<a class="rh-link" href="{{ route('employees.edit', $employee) }}">Modifier<span class="rh-sr"> {{ $employee->first_name }} {{ $employee->last_name }}</span></a>@endcan @break
@endswitch
