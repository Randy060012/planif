<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report->business->name }}, {{ $report->period->label() }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}">
    <script src="{{ asset('js/print.js') }}" defer></script>
</head>
<body class="{{ $report->employee ? 'portrait' : 'landscape' }}">
<div class="screen-only"><button type="button" data-print>Imprimer</button></div>
@include('reports.content')
</body>
</html>
