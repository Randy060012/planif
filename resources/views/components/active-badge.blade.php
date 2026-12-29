@props(['active'])
@if ($active)<x-badge kind="success" symbol="✓">Actif</x-badge>@else<x-badge symbol="—">Inactif</x-badge>@endif
