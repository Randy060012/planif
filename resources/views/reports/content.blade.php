{{-- Corps commun au PDF et à l'impression : lisible en noir et blanc, sans couleur porteuse de sens. --}}
@php
    use App\Support\Format;
@endphp
<header>
    <h1>{{ $report->business->name }}</h1>
    <p>Planning : {{ $report->scope() }}. {{ $report->period->label() }}.<br>Généré le {{ $generatedAt }}</p>
</header>
@if ($report->employee)
    @foreach ($report->rows as $row)
        <p>Matricule {{ $row->employee->matricule }}, contrat {{ $row->employee->contractType->name }}, site de rattachement {{ $row->employee->homeSite->name }}.</p>
        <table>
            <thead><tr><th>Jour</th><th>Horaires</th><th>Pause</th><th>Durée</th><th>Site</th><th>Statut</th></tr></thead>
            <tbody>
                @forelse ($report->cards($row) as $card)
                    <tr>
                        <td>{{ Str::ucfirst($card->slot->start->locale('fr')->isoFormat('dddd D MMMM')) }}</td>
                        <td><b>{{ $card->slot->hours() }}</b>{{ $card->slot->endsNextDay() ? ' (+1 jour)' : '' }}</td>
                        <td>{{ $card->shift->break_minutes }} min</td>
                        <td>{{ Format::duration($card->shift->duration_minutes) }}</td>
                        <td>{{ $card->shift->site->name }}@if ($card->isMobile()) [Mobilité]@endif</td>
                        <td>{{ $card->shift->status->label() }}{{ $card->labels() ? ' ['.implode(', ', $card->labels()).']' : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Aucune affectation sur la période.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
@else
    @foreach ($report->weeks() as $week)
        <section @class(['week', 'break' => ! $loop->first])>
            @if (! $report->period->isWeek())<h2>Semaine {{ collect($week)->filter()->first()->isoWeek() }}</h2>@endif
            <table class="grid">
                <thead><tr><th class="name">Employé</th>@foreach ($week as $day)<th>{{ $day ? Str::ucfirst($day->locale('fr')->isoFormat('ddd D')) : '' }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse ($report->rows as $row)
                        <tr>
                            <td class="name"><b>{{ $row->employee->first_name }} {{ $row->employee->last_name }}</b><br>{{ $row->employee->matricule }}, {{ $row->employee->homeSite->name }}</td>
                            @foreach ($week as $day)
                                <td>
                                    @foreach ($day ? $report->cardsOn($row, $day) : [] as $card)
                                        <div class="shift"><b>{{ $card->slot->hours() }}</b>{{ $card->slot->endsNextDay() ? ' +1' : '' }}<br>{{ $card->shift->status->label() }}@if ($card->isMobile())<br>{{ $card->shift->site->name }} [Mobilité]@endif @if ($card->labels())<br>[{{ implode(', ', $card->labels()) }}]@endif</div>
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="8">Aucun employé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endforeach
@endif
<section @class(['break' => ! $report->employee])>
    <h2>Récapitulatif des heures</h2>
    <table>
        <thead><tr><th>Employé</th><th>Contrat</th>@if ($report->site)<th class="num">Heures sur {{ $report->site->name }}</th>@endif<th class="num">Heures planifiées</th><th class="num">Quota</th><th class="num">Écart</th><th>Alerte</th></tr></thead>
        <tbody>
            @foreach ($report->rows as $row)
                <tr>
                    <td>{{ $row->employee->first_name }} {{ $row->employee->last_name }}</td>
                    <td>{{ $row->employee->contractType->name }}</td>
                    @if ($report->site)<td class="num">{{ Format::hours($report->siteMinutes($row)) }}</td>@endif
                    <td class="num">{{ Format::hours($row->quota->minutes) }}</td>
                    <td class="num">{{ Format::hours($row->quota->quotaMinutes) }}</td>
                    <td class="num">{{ Format::difference($row->quota->difference()) }}</td>
                    <td>{{ $row->quota->isOver() ? 'Dépassement' : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p>Les affectations annulées ne sont ni affichées ni comptées. Les heures planifiées couvrent tous les sites de l’entreprise.</p>
</section>
