<?php

namespace Tests\Feature\Import;

use App\Enums\ImportStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ImportsEmployees;
use Tests\Support\PlansShifts;
use Tests\TestCase;

class ImportUndoTest extends TestCase
{
    use ImportsEmployees, PlansShifts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('imports');
        $this->setUpPlanning();
        $this->inBusiness($this->business, fn () => $this->employee->update(['matricule' => 'M1', 'last_name' => 'Ancien', 'phone' => null]));
        $this->actingAsRole(Role::Grh, $this->business);
    }

    public function test_undoing_restores_the_previous_state(): void
    {
        $before = $this->inBusiness($this->business, fn () => $this->employee->refresh()->getAttributes());
        $import = $this->runImport();
        $kept = $this->inBusiness($this->business, fn () => Employee::where('matricule', 'N2')->sole());
        $this->plan('2026-10-05', employee: $kept);

        // Un deuxième import touche un employé créé par le premier : le lien ne bloque pas.
        $second = $this->importUntilPreview($this->csv(self::HEADER."\nN1;Change;Ana;;;Site Nord;CDI;;;"));
        $this->send('put', $second, 'doublons', ['duplicate_policy' => 'update']);
        $this->confirmImport($second);

        $this->get("/imports/{$import->id}")->assertOk()->assertSee('Annuler cet import');
        $this->send('post', $import, 'annuler')->assertSessionMissing('error');

        $this->inBusiness($this->business, function () use ($import, $before): void {
            $import->refresh();
            $this->assertSame(ImportStatus::Cancelled, $import->status);
            $this->assertSame(['M1', 'N2'], Employee::orderBy('matricule')->pluck('matricule')->all());
            $this->assertSame(array_diff_key($before, ['updated_at' => 1]), array_diff_key($this->employee->refresh()->getAttributes(), ['updated_at' => 1]));
            // L'annexe garde l'employé planifié ; l'autre site créé disparaît.
            $this->assertSame(['Annexe', 'Site Nord', 'Site Sud'], Site::orderBy('name')->pluck('name')->all());
        });

        $this->get("/imports/{$import->id}")->assertSee('Conservés')->assertSee('N2')->assertDontSee('Annuler cet import');
        $this->send('post', $import, 'annuler')->assertSessionHas('error');
        $this->assertSame(1, AuditLog::where('action', 'import_undone')->count());
    }

    public function test_an_import_older_than_the_retention_cannot_be_undone(): void
    {
        $import = $this->runImport();
        $this->travel(6)->days();
        $this->get("/imports/{$import->id}")->assertSee('Annuler cet import');

        $this->travel(1)->days();
        $this->get("/imports/{$import->id}")->assertDontSee('Annuler cet import');
        $this->send('post', $import, 'annuler')->assertSessionHas('error');
        $this->assertSame(4, $this->inBusiness($this->business, fn () => Employee::count()));
    }

    public function test_the_purge_removes_the_file_and_the_personal_data(): void
    {
        $done = $this->runImport();
        $abandoned = $this->importUntilPreview($this->csv(self::HEADER."\nP1;Martin;Léa;;;Site Nord;CDI;;;"));
        $this->travel(5)->days();
        $recent = $this->importUntilPreview($this->csv(self::HEADER."\nP2;Martin;Luc;;;Site Nord;CDI;;;"));
        $this->travel(3)->days();

        $this->artisan('imports:purge')->assertSuccessful();

        $this->assertSame([$recent->stored_path], Storage::disk('imports')->allFiles());
        $this->inBusiness($this->business, function () use ($done, $abandoned, $recent): void {
            foreach ([$done, $abandoned] as $import) {
                $this->assertSame([0, null], [$import->rows()->count(), $import->refresh()->stored_path]);
            }
            $this->assertSame(1, $recent->rows()->count());
            $this->assertSame(3, $done->created_count);
        });

        foreach (['', "/{$done->id}", "/{$abandoned->id}"] as $page) {
            $this->get("/imports{$page}")->assertOk();
        }
        $this->get("/imports/{$abandoned->id}/apercu")->assertRedirect();
        $this->send('post', $abandoned, 'confirmation')->assertSessionHas('error');
    }

    private function runImport()
    {
        $import = $this->importUntilPreview($this->csv(implode("\n", [
            self::HEADER,
            'M1;Récent;Luc;0600000009;luc@example.com;Site Sud;CDD;05/01/2026;31/12/2026;Inactif',
            'N1;Un;Ana;;;Dépôt;CDI;;;',
            'N2;Deux;Bob;;;Annexe;CDI;01/01/2026;;',
            'N3;Trois;Cam;;;Site Nord;CDI;;;',
        ])));
        $this->send('put', $import, 'doublons', ['duplicate_policy' => 'update']);
        $import = $this->confirmImport($import);
        $this->assertSame([3, 1], [$import->created_count, $import->updated_count]);

        return $import;
    }
}
