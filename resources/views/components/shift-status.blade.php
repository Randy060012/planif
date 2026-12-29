@props(['status'])
@switch($status)
    @case(App\Enums\ShiftStatus::Draft)<x-badge kind="draft" symbol="○">Brouillon</x-badge>@break
    @case(App\Enums\ShiftStatus::Validated)<x-badge kind="success" symbol="✓">Validée</x-badge>@break
    @case(App\Enums\ShiftStatus::Cancelled)<x-badge kind="cancelled" symbol="—">Annulée</x-badge>@break
@endswitch
