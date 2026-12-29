<?php

namespace Tests\Feature\Planning;

use App\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Symfony\Component\Process\Process;
use Tests\Support\PlansShifts;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    use PlansShifts, RefreshDatabase;

    /** Sans transaction de test : les autres processus doivent voir les données. */
    protected array $connectionsToTransact = [];

    protected function tearDown(): void
    {
        // La base est reconstruite pour les tests suivants.
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_simultaneous_saves_create_a_single_shift(): void
    {
        $this->setUpPlanning();
        $this->travelBack();
        $startAt = (string) (microtime(true) + 2);
        $processes = [];

        for ($i = 0; $i < 4; $i++) {
            $processes[$i] = new Process(
                [PHP_BINARY, base_path('tests/Support/create-shift.php'), $this->business->id, $this->employee->id, $this->north->id, $this->author->id, $startAt],
                base_path(),
                ['APP_ENV' => 'testing', 'DB_DATABASE' => config('database.connections.mysql.database')],
            );
            $processes[$i]->start();
        }

        $answers = array_map(function (Process $process): string {
            $process->wait();

            return trim($process->getOutput()) ?: $process->getErrorOutput();
        }, $processes);
        sort($answers);

        $this->assertSame(['créée', 'refusée', 'refusée', 'refusée'], $answers);
        $this->inBusiness($this->business, fn () => $this->assertSame(1, Shift::count()));
    }
}
