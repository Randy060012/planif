<?php

use Illuminate\Support\Facades\Schedule;

// Imports de plus de 500 lignes. Inutile, mais sans danger, si un superviseur fait déjà tourner `queue:work`.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(15)->runInBackground();

Schedule::command('db:backup')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('imports:purge')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=336')->dailyAt('02:45');
