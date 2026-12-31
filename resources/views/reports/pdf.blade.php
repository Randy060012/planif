<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $report->filename('pdf') }}</title>
    <link rel="stylesheet" href="{{ public_path('css/print.css') }}">
</head>
<body>
@include('reports.content')
</body>
</html>
