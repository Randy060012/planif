<?php

// Un processus séparé, donc une vraie seconde connexion à la base. Voir ConcurrencyTest.

use App\Exceptions\ShiftRejected;
use App\Models\Business;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\Planning\PlanningService;
use App\Services\Planning\TimeSlot;
use App\Support\Period;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $businessId, $employeeId, $siteId, $userId, $startAt] = $argv;

$app->make(BusinessContext::class)->runAs(Business::findOrFail($businessId), function () use ($app, $employeeId, $siteId, $userId, $startAt): void {
    $slot = TimeSlot::onDay(Period::day('2026-10-05', 'Europe/Paris'), '08:00', '16:00', 60, (int) $siteId);
    $user = User::findOrFail($userId);
    $planning = $app->make(PlanningService::class);
    usleep(max(0, (int) (((float) $startAt - microtime(true)) * 1e6)));

    try {
        $planning->create((int) $employeeId, $slot, null, $user);
        echo 'créée';
    } catch (ShiftRejected) {
        echo 'refusée';
    }
});
