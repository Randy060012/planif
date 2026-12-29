<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Employee;
use App\Models\Site;
use App\Services\Reports\ReportExportService;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\PlansShifts;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use PlansShifts, RefreshDatabase;

    private Business $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlanning();
        $this->other = $this->newBusiness(['name' => 'Concurrente']);
        $this->inBusiness($this->business, function (): void {
            $this->business->update(['name' => 'Hôtel Été & Fils']);
            $this->employee->update(['first_name' => 'Zoé', 'last_name' => '=1+1', 'matricule' => '@M1']);
        });

        foreach (['05', '06', '07'] as $day) {
            $this->plan("2026-10-{$day}");
        }
        $this->plan('2026-10-08', site: $this->south);
        $cancelled = $this->plan('2026-10-09', '09:00', '17:00');
        $this->actingAsRole(Role::Planificateur, $this->business)->post("/planning/affectations/{$cancelled->id}/annuler", ['business_id' => $this->business->id]);
    }

    public function test_screen_excel_and_pdf_show_the_same_hours(): void
    {
        $this->get('/rapports?date=2026-10-05')->assertOk()->assertSee('28')->assertSee('−7');

        $workbook = $this->excel('/rapports/excel?date=2026-10-05');
        $this->assertSame(['Affectations', 'Récapitulatif'], $workbook->getSheetNames());
        $shifts = $workbook->getSheet(0)->toArray(formatData: false);
        $summary = $workbook->getSheet(1)->toArray(formatData: false);

        $this->assertSame('Hôtel Été & Fils', $shifts[0][0]);
        $this->assertSame('Hôtel Été & Fils', $summary[0][0]);
        $this->assertCount(4, array_slice($shifts, 5));
        $this->assertEquals([28, 35, -7], array_slice($summary[5], 5, 3));
        // Rattachement et affectation sont distingués.
        $this->assertSame(['Site Nord', 'Site Sud', 'Oui'], array_slice($shifts[8], 5, 3));

        $html = $this->pdfHtml();
        $this->assertStringContainsString('Hôtel Été &amp; Fils', $html);
        $this->assertStringContainsString('[Mobilité]', $html);
        $this->assertStringContainsString('28', $html);
        $this->assertStringNotContainsString('09:00-17:00', $html);
    }

    public function test_the_pdf_is_a_named_download(): void
    {
        foreach (['', '&periode=mois', "&employe={$this->employee->id}", "&site={$this->south->id}"] as $query) {
            $response = $this->get("/rapports/pdf?date=2026-10-05{$query}")->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }

        $this->assertStringContainsString('planning-hotel-ete-fils-semaine-2026-s41.pdf', $this->get('/rapports/pdf?date=2026-10-05')->headers->get('content-disposition'));
    }

    public function test_text_never_becomes_a_formula(): void
    {
        $sheet = $this->excel('/rapports/excel?date=2026-10-05')->getSheet(0);

        $this->assertSame(["'@M1", "'=1+1"], [$sheet->getCell('B6')->getValue(), $sheet->getCell('C6')->getValue()]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C6')->getDataType());
    }

    public function test_a_site_report_keeps_only_its_shifts(): void
    {
        $rows = array_slice($this->excel("/rapports/excel?date=2026-10-05&site={$this->south->id}")->getSheet(0)->toArray(), 5);

        $this->assertCount(1, $rows);
        $this->assertSame('Site Sud', $rows[0][6]);
    }

    public function test_every_export_is_audited(): void
    {
        $this->get('/rapports/pdf?date=2026-10-05');
        $this->get('/rapports/excel?date=2026-10-05');
        $this->get('/rapports/imprimer?date=2026-10-05')->assertOk()->assertSee('Hôtel Été');
        $this->get('/rapports?date=2026-10-05');

        $logs = AuditLog::where('action', 'exported')->orderBy('id')->get();
        $this->assertSame(['PDF', 'Excel', 'Impression'], $logs->map(fn (AuditLog $log) => $log->new_values['format'])->all());
        $this->assertSame([$this->business->id], $logs->pluck('business_id')->unique()->all());
    }

    public function test_another_business_never_appears(): void
    {
        [$site, $employee] = $this->inBusiness($this->other, fn () => [$site = Site::factory()->create(['name' => 'Site Secret']), Employee::factory()->create(['last_name' => 'Secret', 'home_site_id' => $site->id])]);

        foreach (['', '/pdf', '/excel', '/imprimer'] as $page) {
            $this->get("/rapports{$page}?site={$site->id}")->assertNotFound();
            $this->get("/rapports{$page}?employe={$employee->id}")->assertNotFound();
        }

        $this->assertStringNotContainsString('Secret', $this->pdfHtml());
    }

    private function pdfHtml(): string
    {
        return $this->inBusiness($this->business, fn () => view('reports.pdf', [
            'report' => app(ReportExportService::class)->build(Period::week('2026-10-05', 'Europe/Paris'), null, null),
            'generatedAt' => 'maintenant',
        ])->render());
    }

    private function excel(string $url): Spreadsheet
    {
        $path = $this->get($url)->assertOk()->getFile()->getPathname();
        // Le convertisseur de l'export resterait actif pendant la relecture.
        Cell::setValueBinder(new DefaultValueBinder);

        return IOFactory::load($path);
    }
}
