{{-- Un badge par sorte d'alerte ; le détail se lit au survol et au lecteur d'écran. --}}
@props(['issues'])
@foreach (collect($issues)->groupBy(fn ($issue) => $issue->code->label()) as $label => $group)
    <x-badge :kind="$group[0]->code->kind()" :symbol="$group[0]->code->symbol()" :title="$group->pluck('message')->join(' ')">{{ $label }}</x-badge>
@endforeach
