<?php

namespace Tests\Support;

use App\Models\Import;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Parcours d'un import par les vraies routes. */
trait ImportsEmployees
{
    protected const HEADER = 'Matricule;Nom;Prénom;Téléphone;E-mail;Site;Contrat;Date de début;Date de fin;Statut';

    protected function csv(string $content, string $name = 'employes.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /**
     * @param  array<string, list<list<mixed>>>  $sheets
     */
    protected function xlsx(array $sheets, ?callable $edit = null, string $name = 'employes.xlsx'): UploadedFile
    {
        Cell::setValueBinder(new DefaultValueBinder);
        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);

        foreach ($sheets as $title => $rows) {
            $book->createSheet()->setTitle($title)->fromArray($rows, strictNullComparison: true);
        }

        if ($edit) {
            $edit($book);
        }

        $path = tempnam(sys_get_temp_dir(), 'import');
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, $name, test: true);
    }

    protected function upload(UploadedFile $file): TestResponse
    {
        return $this->post('/imports', ['business_id' => $this->business->id, 'file' => $file]);
    }

    /** Dépose le fichier et accepte toutes les propositions, jusqu'à l'aperçu. */
    protected function importUntilPreview(UploadedFile $file, array $values = []): Import
    {
        $this->upload($file)->assertSessionHasNoErrors()->assertRedirect();
        $import = $this->lastImport();
        $columns = $this->get("/imports/{$import->id}/colonnes")->assertOk()['columns'];
        $this->send('put', $import, 'colonnes', ['columns' => $columns])->assertSessionHasNoErrors()->assertRedirect("/imports/{$import->id}/valeurs");

        $form = $this->get("/imports/{$import->id}/valeurs")->assertOk()['groups']
            ->mapWithKeys(fn (array $group) => [$group['field']->value => array_map(fn (string $value) => $values[$value] ?? $group['chosen'][$value], $group['values'])])
            ->all();
        $this->send('put', $import, 'valeurs', $form)->assertSessionHasNoErrors()->assertRedirect("/imports/{$import->id}/apercu");
        $this->get("/imports/{$import->id}/apercu")->assertOk();

        return $this->lastImport();
    }

    protected function send(string $method, Import $import, string $step, array $data = []): TestResponse
    {
        return $this->{$method}("/imports/{$import->id}/{$step}", ['business_id' => $this->business->id, ...$data]);
    }

    protected function confirmImport(Import $import): Import
    {
        $this->send('post', $import, 'confirmation')->assertRedirect("/imports/{$import->id}")->assertSessionMissing('error');

        return $this->lastImport();
    }

    protected function lastImport(): Import
    {
        return $this->inBusiness($this->business, fn () => Import::latest('id')->firstOrFail());
    }

    /**
     * @return array<int, string> numéro de ligne => statut
     */
    protected function statuses(Import $import): array
    {
        return $this->inBusiness($this->business, fn () => $import->rows()->orderBy('row_number')->get()->mapWithKeys(fn ($row) => [$row->row_number => $row->status->value])->all());
    }
}
