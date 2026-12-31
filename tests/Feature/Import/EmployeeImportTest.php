<?php

namespace Tests\Feature\Import;

use App\Enums\ImportStatus;
use App\Enums\Role;
use App\Jobs\ProcessImport;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\ImportMapping;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\ImportsEmployees;
use Tests\Support\PlansShifts;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use ImportsEmployees, PlansShifts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('imports');
        $this->setUpPlanning();
        $this->inBusiness($this->business, fn () => $this->employee->update(['matricule' => 'M1']));
        $this->actingAsRole(Role::Grh, $this->business);
    }

    public function test_an_excel_file_with_other_column_names_and_order(): void
    {
        $file = $this->xlsx(['Notes' => [['Titre'], ['texte']], 'Équipe' => [
            ['Liste du personnel'],
            ['Type', 'Tel mobile', 'Prénom usuel', 'Nom de famille', 'Poste', 'Entrée', 'Commentaires', 'Matricule'],
            ['cdi', 612345678, '  Zoé ', 'Lefèvre', 'site  nord', Date::PHPToExcel('2026-01-05'), 'Badge remis', 42],
            [null, null, null, null, null, null, null, null],
            ['Stagiaire', '06 11 22 33 44', 'Ali', 'Ben Salah', 'Annexe Est', '15/02/2026', '', null],
        ]], function (Spreadsheet $book): void {
            $sheet = $book->getSheetByName('Équipe');
            $sheet->getStyle('F3')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $sheet->getStyle('H3')->getNumberFormat()->setFormatCode('00000');
        });
        $this->upload($file)->assertSessionHasNoErrors();
        $import = $this->lastImport();
        $this->send('put', $import, 'feuille', ['sheet' => 'Équipe', 'header_row' => 2])->assertSessionHasNoErrors();

        $columns = $this->get("/imports/{$import->id}/colonnes")->assertOk()->assertSee('Commentaires')['columns'];
        ksort($columns);
        $this->assertSame(['contract_type', 'phone', 'first_name', 'last_name', 'home_site', 'start_date', 'matricule'], array_values($columns));
        $this->assertArrayNotHasKey(6, $columns);

        $this->send('put', $import, 'colonnes', ['columns' => $columns, 'save_as' => 'Export paie'])->assertSessionHasNoErrors();
        $page = $this->get("/imports/{$import->id}/valeurs")->assertSee('Créer le site « Annexe Est »');
        $this->assertEquals(['Annexe Est' => 'new', 'site nord' => (string) $this->north->id], $page['groups']->first()['chosen']);

        $form = $page['groups']->mapWithKeys(fn ($group) => [$group['field']->value => array_map(fn ($value) => $group['chosen'][$value], $group['values'])])->all();
        $this->send('put', $import, 'valeurs', $form)->assertSessionHasNoErrors();

        // Rien n'est écrit avant la confirmation.
        $this->inBusiness($this->business, fn () => $this->assertSame([1, 2], [Employee::count(), Site::count()]));
        $this->assertSame([3 => 'to_create', 5 => 'to_create'], $this->statuses($import));

        $import = $this->confirmImport($import);
        $this->assertSame([ImportStatus::Completed, 2, 0, 0, 0], [$import->status, $import->created_count, $import->updated_count, $import->skipped_count, $import->error_count]);

        $this->inBusiness($this->business, function () use ($import): void {
            $zoe = Employee::where('matricule', '00042')->sole();
            $this->assertSame(['Zoé', 'Lefèvre', '+33612345678', $this->north->id, '2026-01-05', $import->id], [$zoe->first_name, $zoe->last_name, $zoe->phone, $zoe->home_site_id, $zoe->start_date->toDateString(), $zoe->import_id]);

            $ali = Employee::where('last_name', 'Ben Salah')->with('homeSite')->sole();
            $this->assertSame(['EMP-0001', '+33611223344', 'Annexe Est', 'ANNEXE-EST', $import->id], [$ali->matricule, $ali->phone, $ali->homeSite->name, $ali->homeSite->code, $ali->homeSite->import_id]);
            $this->assertSame('phone', ImportMapping::where('name', 'Export paie')->sole()->mapping['tel mobile']);
        });

        $this->assertSame(1, AuditLog::where('action', 'imported')->count());
    }

    public function test_a_saved_mapping_is_reused(): void
    {
        $this->upload($this->csv("A;B;C;D\nMartin;Léa;Site Nord;CDI"));
        $first = $this->lastImport();
        $this->send('put', $first, 'colonnes', ['columns' => ['last_name', 'first_name', 'home_site', 'contract_type'], 'save_as' => 'Lettres'])->assertSessionHasNoErrors();
        $this->upload($this->csv("D;C;B;A;E\nCDI;Site Nord;Léa;Martin;x"));

        $id = $this->inBusiness($this->business, fn () => ImportMapping::sole()->id);
        $columns = $this->get("/imports/{$this->lastImport()->id}/colonnes?correspondance={$id}")->assertOk()['columns'];
        $this->assertSame(['contract_type', 'home_site', 'first_name', 'last_name'], $columns);
    }

    public function test_required_columns_are_checked_by_the_server(): void
    {
        $this->upload($this->csv(self::HEADER."\n;Martin;Léa;;;Site Nord;CDI;;;"));
        $import = $this->lastImport();

        $this->send('put', $import, 'colonnes', ['columns' => [1 => 'last_name', 2 => 'last_name']])->assertSessionHasErrors('columns');
        $this->send('put', $import, 'colonnes', ['columns' => [1 => 'last_name', 2 => 'is_owner']])->assertSessionHasErrors('columns.2');
        $this->get("/imports/{$import->id}/confirmation")->assertRedirect("/imports/{$import->id}");
        $this->send('post', $import, 'confirmation')->assertSessionHas('error');
        $this->inBusiness($this->business, fn () => $this->assertSame(1, Employee::count()));
    }

    public function test_every_bad_line_is_listed_and_the_others_are_imported(): void
    {
        $import = $this->importUntilPreview($this->csv(implode("\n", [
            self::HEADER,
            'A1;Martin;Léa;06 12 34 56 78;lea@example.com;Site Nord;CDI;05/01/2026;;Actif',
            'A2;;Paul;;;Site Nord;CDI;;;',
            'A3;Petit;Jo;;;Site Nord;Interim;;;',
            'A4;Grand;Al;;;Site Nord;CDI;31/02/2026;;',
            'A5;Durand;Mo;;;Site Nord;CDI;01/06/2026;01/05/2026;',
            'A6;Noir;Eva;12;pas-un-mail;Site Nord;CDI;2026-03-01;;Inactif',
            '=1+1;Blanc;Ana;;;Site Nord;CDI;;;',
        ])));

        $this->assertSame([2 => 'to_create', 3 => 'error', 4 => 'error', 5 => 'error', 6 => 'error', 7 => 'to_create', 8 => 'to_create'], $this->statuses($import));

        $csv = $this->get("/imports/{$import->id}/erreurs")->assertOk()->streamedContent();
        $this->assertSame(5, substr_count($csv, "\n"));
        foreach (['3;"Nom manquant.', 'Type de contrat « Interim » non associé.', 'Date de début illisible.', 'Date de fin avant la date de début.'] as $expected) {
            $this->assertStringContainsString($expected, $csv);
        }

        $import = $this->confirmImport($import);
        $this->assertSame([3, 4], [$import->created_count, $import->error_count]);

        $this->inBusiness($this->business, function (): void {
            $this->assertSame(0, Employee::whereIn('matricule', ['A2', 'A3', 'A4', 'A5'])->count());
            $eva = Employee::where('matricule', 'A6')->sole();
            $this->assertSame([null, null, 'inactive'], [$eva->phone, $eva->email, $eva->status->value]);
            // Texte gardé tel quel, date du jour par défaut.
            $this->assertSame('2026-10-01', Employee::where('matricule', '=1+1')->sole()->start_date->toDateString());
        });
    }

    public function test_a_formula_stays_text_and_the_error_file_is_safe(): void
    {
        $import = $this->importUntilPreview($this->xlsx(['Liste' => [
            ['Nom', 'Prénom', 'Site', 'Contrat'],
            ['=1+1', '=HYPERLINK("http://x","y")', 'Site Nord', 'CDI'],
            ['@SUM(A1)', '', 'Site Nord', 'CDI'],
        ]]));

        $this->assertStringContainsString(";'@SUM(A1);", $this->get("/imports/{$import->id}/erreurs")->streamedContent());
        $this->confirmImport($import);
        $this->inBusiness($this->business, fn () => $this->assertSame(1, Employee::where('last_name', '=1+1')->count()));
    }

    public function test_duplicates_follow_the_chosen_policy(): void
    {
        $other = $this->newBusiness();
        $foreign = $this->inBusiness($other, fn () => Employee::factory()->create(['matricule' => 'B1', 'last_name' => 'Voisin']));
        $this->inBusiness($this->business, function (): void {
            $this->employee->update(['matricule' => 'M1', 'last_name' => 'Ancien', 'first_name' => 'Luc', 'phone' => '+33600000001', 'email' => 'luc@example.com']);
            $this->newEmployee(['matricule' => 'M2', 'last_name' => 'Roche', 'first_name' => 'Ida', 'phone' => '+33600000002']);
        });

        $lines = [
            self::HEADER,
            'm1;Nouveau;Luc;0600000009;;Site Sud;CDI;;;',  // même matricule
            ';ROCHE;Ida;06 00 00 00 02;;Site Nord;CDI;;;', // même nom et même téléphone
            ';Roche;Ida;06 00 00 00 03;;Site Nord;CDI;;;', // homonyme
            'B1;Neuf;Kim;;;Site Nord;CDI;;;',              // matricule d'une autre entreprise
            'B1;Neuf;Kim;;;Site Nord;CDI;;;',              // doublon dans le fichier
        ];
        $import = $this->importUntilPreview($this->csv(implode("\n", $lines)));
        $this->assertSame([2 => 'duplicate', 3 => 'duplicate', 4 => 'to_create', 5 => 'to_create', 6 => 'duplicate'], $this->statuses($import));

        $first = $this->confirmImport($import);
        $this->assertSame([2, 0, 3], [$first->created_count, $first->updated_count, $first->skipped_count]);
        $this->assertSame('Ancien', $this->inBusiness($this->business, fn () => $this->employee->refresh()->last_name));

        $second = $this->importUntilPreview($this->csv(implode("\n", $lines)));
        $this->send('put', $second, 'doublons', ['duplicate_policy' => 'update'])->assertRedirect();
        $this->assertSame([2 => 'to_update', 3 => 'to_update', 4 => 'to_update', 5 => 'to_update', 6 => 'duplicate'], $this->statuses($second));
        $second = $this->confirmImport($second);

        $this->inBusiness($this->business, function () use ($second): void {
            $this->employee->refresh();
            // La cellule e-mail vide n'efface rien ; le matricule ne change pas.
            $this->assertSame(['M1', 'Nouveau', '+33600000009', 'luc@example.com', $this->south->id], [$this->employee->matricule, $this->employee->last_name, $this->employee->phone, $this->employee->email, $this->employee->home_site_id]);
            $this->assertSame(4, Employee::count());
            $this->assertSame(0, $second->created_count);
        });
        $this->assertSame('Voisin', $this->inBusiness($other, fn () => $foreign->refresh()->last_name));
    }

    public function test_an_employee_added_after_the_preview_is_not_duplicated(): void
    {
        $import = $this->importUntilPreview($this->csv(self::HEADER."\nZ1;Martin;Léa;;;Site Nord;CDI;;;"));
        $this->inBusiness($this->business, fn () => $this->newEmployee(['matricule' => 'Z1']));
        $import = $this->confirmImport($import);

        $this->assertSame([ImportStatus::Completed, 0, 1], [$import->status, $import->created_count, $import->skipped_count]);
    }

    public function test_generated_numbers_avoid_those_of_the_file(): void
    {
        $this->inBusiness($this->business, fn () => $this->employee->update(['matricule' => 'M1']));
        $import = $this->importUntilPreview($this->csv(self::HEADER."\n;Un;A;;;Site Nord;CDI;;;\nEMP-0001;Deux;B;;;Site Nord;CDI;;;\n;Trois;C;;;Site Nord;CDI;;;"));
        $this->confirmImport($import);

        $this->assertEqualsCanonicalizing(['EMP-0001', 'EMP-0002', 'EMP-0003'], $this->inBusiness($this->business, fn () => Employee::whereIn('last_name', ['Un', 'Deux', 'Trois'])->pluck('matricule')->all()));
    }

    #[DataProvider('csvFiles')]
    public function test_csv_encodings_and_separators(string $content): void
    {
        $import = $this->importUntilPreview($this->csv($content));
        $this->confirmImport($import);

        $this->assertSame(1, $this->inBusiness($this->business, fn () => Employee::where('last_name', 'Lefèvre, dit "Lé"')->where('first_name', 'Zoé')->count()));
    }

    public static function csvFiles(): array
    {
        $semicolon = "Nom;Prénom;Site;Contrat\r\n\"Lefèvre, dit \"\"Lé\"\"\";Zoé;Site Nord;CDI\r\n";
        $comma = "Nom,Prénom,Site,Contrat\n\"Lefèvre, dit \"\"Lé\"\"\",Zoé,Site Nord,CDI";

        return [
            'UTF-8 point-virgule' => [$semicolon],
            'UTF-8 virgule' => [$comma],
            'UTF-8 avec marque' => ["\u{FEFF}{$semicolon}"],
            'Windows-1252' => [mb_convert_encoding($semicolon, 'Windows-1252', 'UTF-8')],
            'UTF-16 tabulations' => ["\xFF\xFE".mb_convert_encoding(str_replace(';', "\t", $semicolon), 'UTF-16LE', 'UTF-8')],
        ];
    }

    #[DataProvider('refusedFiles')]
    public function test_refused_files(string $name, string $content, string $message): void
    {
        $this->upload($this->csv($content, $name))->assertSessionHasErrors('file');

        $this->assertStringContainsString($message, session('errors')->first('file'));
        $this->assertSame([], Storage::disk('imports')->allFiles());
        $this->assertDatabaseCount('imports', 0);
    }

    public static function refusedFiles(): array
    {
        return [
            'Word' => ['liste.docx', 'x', 'Copiez la liste dans Excel'],
            'PDF' => ['liste.pdf', '%PDF-1.4', 'Copiez la liste dans Excel'],
            'macros' => ['liste.xlsm', 'x', 'enregistrez-le au format Excel (.xlsx) ou CSV'],
            'programme' => ['liste.php', '<?php', 'Seuls les fichiers Excel'],
            'faux Excel' => ['liste.xlsx', 'pas un classeur', "n'est pas un classeur Excel lisible"],
            'faux CSV' => ['liste.csv', "PK\x03\x04\0\0", "n'est pas un CSV"],
            'vide' => ['liste.csv', '', "La ligne d'en-tête 1 est vide"],
            'en-tête seul' => ['liste.csv', 'Nom;Prénom', "Aucune ligne sous l'en-tête"],
        ];
    }

    public function test_limits_come_from_the_business_settings(): void
    {
        $this->set('import_max_rows', 2);
        $this->upload($this->csv("Nom\nA\nB\nC"))->assertSessionHasErrors(['file' => 'Le fichier dépasse 2 lignes. Découpez-le en plusieurs fichiers.']);
        $this->upload($this->csv("Nom\nA\n\nB\n\n"))->assertSessionHasNoErrors();

        $this->set('import_max_size_mb', 1);
        $this->upload(UploadedFile::fake()->create('gros.csv', 1100))->assertSessionHasErrors(['file' => 'Le fichier dépasse 1 Mo.']);
    }

    public function test_the_import_is_reserved_and_confined(): void
    {
        $import = $this->importUntilPreview($this->csv(self::HEADER."\nZ1;Martin;Léa;;;Site Nord;CDI;;;"));
        $path = $import->stored_path;
        $this->assertMatchesRegularExpression("#^{$this->business->id}/[0-9a-f-]{36}$#", $path);

        $this->actingAsRole(Role::Planificateur, $this->business);
        foreach (['', '/creer', '/modele', "/{$import->id}", "/{$import->id}/apercu", "/{$import->id}/donnees", "/{$import->id}/erreurs"] as $page) {
            $this->get("/imports{$page}")->assertForbidden();
        }
        $this->upload($this->csv('Nom'))->assertForbidden();
        $this->send('post', $import, 'confirmation')->assertForbidden();
        $this->send('post', $import, 'annuler')->assertForbidden();

        $this->actingAsRole(Role::Admin, $this->newBusiness())->get("/imports/{$import->id}/donnees")->assertNotFound();
    }

    public function test_the_preview_table_is_filtered_by_the_server(): void
    {
        $import = $this->importUntilPreview($this->csv(self::HEADER."\nZ1;<b>Éric</b>;Léa;;;Site Nord;CDI;;;\nZ2;Petit;;;;Site Sud;CDI;;;"));
        $data = fn (array $query) => $this->getJson("/imports/{$import->id}/donnees?".http_build_query($query))->assertOk()->json();

        $all = $data([]);
        $this->assertSame(2, $all['recordsTotal']);
        $this->assertStringNotContainsString('<b>Éric', implode($all['data'][0]));
        $this->assertSame('3', $data(['columns' => [5 => ['search' => ['value' => 'Erreur']]]])['data'][0][0]);
        $this->assertSame(1, $data(['search' => ['value' => 'ERIC']])['recordsFiltered']);
        $this->assertSame(1, $data(['columns' => [3 => ['search' => ['value' => 'Site Sud']]]])['recordsFiltered']);
    }

    public function test_600_lines_go_through_the_queue_with_a_progress_page(): void
    {
        Queue::fake();
        $import = $this->importUntilPreview($this->lines(600));
        $import = $this->confirmImport($import);

        $this->assertTrue($import->isQueued());
        $this->assertSame(1, $this->inBusiness($this->business, fn () => Employee::count()));
        $this->get("/imports/{$import->id}")->assertOk()->assertSee('Import en cours');
        $this->getJson("/imports/{$import->id}/progress")->assertExactJson(['done' => false, 'percent' => 0]);
        // Un deuxième clic ne lance rien.
        $this->send('post', $import, 'confirmation')->assertSessionHas('error');

        // Le job s'exécute sans session ni entreprise active.
        Queue::assertPushed(ProcessImport::class, 1);
        $job = Queue::pushed(ProcessImport::class)->first();
        $this->context()->forget();
        app()->call([$job, 'handle']);

        $import = $this->lastImport();
        $this->assertSame([ImportStatus::Completed, 600, false], [$import->status, $import->created_count, $import->isQueued()]);
        $this->getJson("/imports/{$import->id}/progress")->assertJson(['done' => true]);
        $this->assertSame($import->user_id, AuditLog::where('action', 'imported')->sole()->user_id);
    }

    public function test_a_failed_job_writes_nothing_and_can_be_retried(): void
    {
        Queue::fake();
        $import = $this->confirmImport($this->importUntilPreview($this->lines(501)));
        Employee::creating(fn (Employee $employee) => $employee->last_name === 'Nom 400' ? throw new RuntimeException('Panne') : null);
        $job = Queue::pushed(ProcessImport::class)->first();

        try {
            app()->call([$job, 'handle']);
            $this->fail('Le job devait échouer.');
        } catch (RuntimeException $exception) {
            $job->failed($exception);
        }

        $import = $this->lastImport();
        $this->assertSame([ImportStatus::Failed, false], [$import->status, $import->isQueued()]);
        $this->assertSame(1, $this->inBusiness($this->business, fn () => Employee::count()));
        $this->get("/imports/{$import->id}/confirmation")->assertOk()->assertSee('pas abouti')->assertDontSee('Panne');
        $this->assertTrue($this->confirmImport($import)->isQueued());
    }

    public function test_2000_lines_stay_within_the_memory_of_a_small_server(): void
    {
        $rows = [['Matricule', 'Nom', 'Prénom', 'Téléphone', 'E-mail', 'Site', 'Contrat', 'Date de début', 'Date de fin', 'Statut']];
        for ($line = 1; $line <= 2000; $line++) {
            $rows[] = ["X{$line}", "Nom {$line}", "Prénom {$line}", '06'.str_pad((string) $line, 8, '0', STR_PAD_LEFT), "p{$line}@example.com", $line % 2 ? 'Site Nord' : 'Site Sud', 'CDI', '05/01/2026', '', 'Actif'];
        }
        $file = $this->xlsx(['Liste' => $rows]);
        unset($rows);
        gc_collect_cycles();
        memory_reset_peak_usage();
        $before = memory_get_usage();

        $import = $this->importUntilPreview($file);
        $this->assertLessThan(64 * 1024 * 1024, memory_get_peak_usage() - $before);

        $this->confirmImport($import);
        $this->assertSame(2000, $this->lastImport()->created_count);
        $this->assertLessThan(96 * 1024 * 1024, memory_get_peak_usage() - $before);

        $this->upload($this->lines(2001))->assertSessionHasErrors('file');
    }

    public function test_a_cover_sheet_is_skipped(): void
    {
        $import = $this->importUntilPreview($this->xlsx(['Garde' => [['Entreprise']], 'Équipe' => [['Nom', 'Prénom', 'Site', 'Contrat'], ['Martin', 'Léa', 'Site Nord', 'CDI']]]));

        $this->assertSame(['Équipe', 1], [$import->mapping['sheet'], $import->total_rows]);
    }

    public function test_the_template_can_be_imported(): void
    {
        $path = $this->get('/imports/modele')->assertOk()->getFile()->getPathname();
        $import = $this->importUntilPreview(new UploadedFile($path, 'modele.xlsx', test: true));

        $this->assertSame([2 => 'to_create'], $this->statuses($import));
    }

    private function lines(int $count): UploadedFile
    {
        return $this->csv(self::HEADER."\n".implode("\n", array_map(fn (int $line) => "X{$line};Nom {$line};Alex;;;Site Nord;CDI;05/01/2026;;", range(1, $count))));
    }
}
