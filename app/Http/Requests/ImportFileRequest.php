<?php

namespace App\Http\Requests;

use App\Models\Import;
use App\Services\SettingsRepository;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class ImportFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Import::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $size = app(SettingsRepository::class)->integer('import_max_size_mb');

        return [
            'file' => ['bail', 'required', 'file', $this->checkFormat(...), "max:{$this->kilobytes($size)}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $size = app(SettingsRepository::class)->integer('import_max_size_mb');

        return [
            'file.required' => 'Choisissez un fichier.',
            'file.max' => "Le fichier dépasse {$size} Mo.",
            'file.uploaded' => "Le fichier n'a pas pu être envoyé. Il dépasse peut-être la taille acceptée par le serveur.",
        ];
    }

    private function checkFormat(string $attribute, mixed $file, Closure $fail): void
    {
        $extension = $file instanceof UploadedFile ? strtolower($file->getClientOriginalExtension()) : '';

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            $fail(match ($extension) {
                'doc', 'docx', 'pdf', 'odt' => 'Un fichier Word ou PDF ne peut pas être importé. Copiez la liste dans Excel, puis enregistrez-la au format .xlsx ou CSV.',
                'xlsm', 'xlsb', 'xls', 'ods' => "Le format .{$extension} n'est pas accepté. Ouvrez le fichier et enregistrez-le au format Excel (.xlsx) ou CSV.",
                default => 'Seuls les fichiers Excel (.xlsx) et CSV sont acceptés. Convertissez votre liste dans un de ces formats.',
            });
        }
    }

    private function kilobytes(int $megabytes): int
    {
        return $megabytes * 1024;
    }
}
