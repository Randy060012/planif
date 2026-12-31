<section class="rh-card rh-box app-fixed">
    <h2 class="rh-section">Résultat</h2>
    <div class="rh-head app-spaced">
        <div><span class="rh-meta">Durée{{ $single ? '' : ' par jour' }}</span><div class="rh-big">{{ $minutes === null ? '–' : App\Support\Format::duration($minutes) }}</div>@if ($endsNextDay)<span class="rh-meta">Fin le lendemain (+1 jour)</span>@endif</div>
        @if ($quota)<div><span class="rh-meta">Semaine de {{ $employee->first_name }} {{ $employee->last_name }}</span><div class="rh-big">{{ $quota->label() }}</div></div>@endif
    </div>
    @if ($quota)<div @class(['rh-meter', 'is-over' => $quota->isOver()])><b style="width:{{ $quota->percent() }}%"></b></div>@endif
    @if ($errors || $alerts)
        <div class="app-stack app-spaced">
            @foreach ($errors as $message)<div class="rh-alert rh-alert--danger"><span aria-hidden="true">✕</span><div>{{ $message }}</div></div>@endforeach
            @foreach ($alerts as $issue)<div class="rh-alert rh-alert--{{ $issue->code->kind() }}"><span aria-hidden="true">{{ $issue->code->symbol() }}</span><div>{{ $issue->message }}</div></div>@endforeach
        </div>
    @endif
</section>
<section class="rh-card rh-box">
    <h2 class="rh-section">{{ $employee ? 'Sa semaine' : 'Semaine' }}</h2>
    @if ($employee)
        <ul class="rh-list">
            @foreach ($days as $day)
                <li><b>{{ Str::ucfirst($day['label']) }}</b><span class="rh-num">{{ $day['existing'] ? implode(', ', $day['existing']) : ($day['new'] ? '' : 'Libre') }}@if ($day['new']) <b>{{ implode(', ', $day['new']) }} · {{ $single ? 'cette affectation' : 'nouveau' }}</b>@endif</span></li>
            @endforeach
        </ul>
    @else
        <p class="rh-meta">Choisissez un employé pour voir ses heures et ses jours libres.</p>
    @endif
</section>
