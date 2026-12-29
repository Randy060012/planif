@props(['card', 'withSite' => false])
@php
    $status = $card->shift->status;
    [$symbol, $name] = match ($status) {
        App\Enums\ShiftStatus::Draft => ['○', 'Brouillon'],
        App\Enums\ShiftStatus::Validated => ['✓', 'Validée'],
        App\Enums\ShiftStatus::Cancelled => ['—', 'Annulée'],
    };
@endphp
<a href="{{ route('planning.shifts.show', $card->shift) }}" title="{{ $card->details() }}" @class([
    'rh-shift',
    'rh-shift--draft' => $status === App\Enums\ShiftStatus::Draft,
    'rh-shift--cancelled' => $card->isCancelled(),
    'rh-shift--conflict' => $card->hasConflict(),
])>
    <time datetime="{{ $card->slot->start->toIso8601String() }}">{{ $card->slot->hours() }}@if ($card->slot->endsNextDay()) <small>+1</small>@endif</time>
    <span><span aria-hidden="true">{{ $symbol }}</span> {{ $name }}</span>
    @if ($withSite || $card->isMobile())<span>{{ $card->shift->site->name }}</span>@endif
    @if ($card->isMobile() && ! $card->isCancelled())<x-badge kind="info" symbol="⇄">Mobilité</x-badge>@endif
    <x-issue-badges :issues="$card->issues" />
    @if ($card->issues)<span class="rh-sr">{{ $card->details() }}</span>@endif
</a>
