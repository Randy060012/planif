{{-- Une carte par entreprise ; un clic l'active. `figures` est réservé au propriétaire. --}}
@props(['businesses', 'current' => null, 'figures' => []])
<form class="app-choices" method="post" action="{{ route('business.activate') }}">
    @csrf
    @foreach ($businesses as $business)
        <button type="submit" name="business" value="{{ $business->id }}" class="rh-card rh-box app-choice" @if ($business->is($current)) aria-current="true" @endif>
            <span class="rh-head">
                <span><span class="rh-section">{{ $business->name }}</span><br><span class="rh-meta">{{ $business->sector ?? 'Secteur non renseigné' }}</span></span>
                @if (! $business->is_active)<x-badge symbol="—">Désactivée</x-badge>@elseif ($business->is($current))<x-badge kind="success" symbol="✓">Active</x-badge>@endif
            </span>
            @isset ($figures[$business->id])
                <span class="app-figures">
                    <span><b>{{ $figures[$business->id]['employees'] }}</b>employés actifs</span>
                    <span><b>{{ $figures[$business->id]['sites'] }}</b>sites actifs</span>
                    <span><b>{{ App\Support\Format::hours($figures[$business->id]['minutes']) }}</b>cette semaine</span>
                    <span @class(['is-problem' => $figures[$business->id]['problems'] > 0])><b>{{ $figures[$business->id]['problems'] }}</b>conflits et dépassements</span>
                </span>
            @endisset
        </button>
    @endforeach
</form>
