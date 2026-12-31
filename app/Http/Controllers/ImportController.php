<?php

namespace App\Http\Controllers;

use App\Enums\DuplicatePolicy;
use App\Enums\ImportField;
use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Exceptions\ImportRejected;
use App\Exports\ImportTemplate;
use App\Http\Requests\ImportColumnsRequest;
use App\Http\Requests\ImportFileRequest;
use App\Http\Requests\ImportPolicyRequest;
use App\Http\Requests\ImportSheetRequest;
use App\Http\Requests\ImportValuesRequest;
use App\Http\Requests\TableRequest;
use App\Models\Import;
use App\Models\ImportMapping;
use App\Services\BusinessContext;
use App\Services\Import\ColumnMappingService;
use App\Services\Import\EmployeeImportService;
use App\Services\Import\ImportErrorFile;
use App\Services\Import\ImportProgress;
use App\Services\Import\ImportWriter;
use App\Services\SettingsRepository;
use App\Services\Tables\ImportRowTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly EmployeeImportService $imports,
        private readonly ImportWriter $writer,
        private readonly ColumnMappingService $mapping,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Import::class);

        return view('imports.index', ['imports' => Import::with('user')->latest('id')->get(), 'timezone' => $this->context->business()->timezone]);
    }

    public function create(SettingsRepository $settings): View
    {
        Gate::authorize('create', Import::class);

        return view('imports.create', [
            'maxSize' => $settings->integer('import_max_size_mb'),
            'maxRows' => $settings->integer('import_max_rows'),
            'retention' => $settings->integer('import_retention_days'),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        Gate::authorize('create', Import::class);

        return Excel::download(app(ImportTemplate::class), 'modele-import-employes.xlsx');
    }

    public function store(ImportFileRequest $request): RedirectResponse
    {
        try {
            $import = $this->imports->upload($request->file('file'), $request->user());
        } catch (ImportRejected $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        return redirect()->route('imports.columns', $import);
    }

    /** Suivi et résultat. Un import inachevé reprend à son étape. */
    public function show(Import $import, ImportProgress $progress): View|RedirectResponse
    {
        Gate::authorize('view', $import);

        if (! $import->isQueued() && $import->stored_path !== null) {
            $step = match ($import->status) {
                ImportStatus::Uploaded => 'imports.columns',
                ImportStatus::Mapped => 'imports.values',
                ImportStatus::Validated => 'imports.preview',
                ImportStatus::Failed => 'imports.confirm',
                default => null,
            };

            if ($step !== null) {
                return redirect()->route($step, $import);
            }
        }

        return view('imports.show', [
            'import' => $import,
            'timezone' => $this->context->business()->timezone,
            'percent' => $progress->percent($import),
            'canUndo' => $this->writer->canUndo($import),
            'hasRows' => $import->rows()->exists(),
        ]);
    }

    public function progress(Import $import, ImportProgress $progress): JsonResponse
    {
        Gate::authorize('view', $import);

        return response()->json(['done' => ! $import->isQueued(), 'percent' => $progress->percent($import)]);
    }

    public function sheet(ImportSheetRequest $request, Import $import): RedirectResponse
    {
        return $this->step('imports.columns', $import, 'sheet', fn () => $this->imports->chooseSheet($import, $request->validated('sheet'), $request->integer('header_row')));
    }

    public function columns(Request $request, Import $import): View|RedirectResponse
    {
        return $this->editable($import, function () use ($request, $import): View {
            $headers = $import->mapping['headers'];
            $saved = $request->query('correspondance');
            $saved = is_string($saved) && $saved !== '' ? ImportMapping::findOrFail((int) $saved) : null;

            return view('imports.columns', [
                'import' => $import,
                'fields' => ImportField::cases(),
                'required' => ImportField::required(),
                'columns' => $saved ? $this->mapping->fromSaved($saved, $headers) : ($import->mapping['columns'] ?? $this->mapping->suggest($headers)),
                'saved' => $saved,
                'savedMappings' => ImportMapping::orderBy('name')->pluck('name', 'id'),
            ]);
        });
    }

    public function updateColumns(ImportColumnsRequest $request, Import $import): RedirectResponse
    {
        return $this->step('imports.values', $import, 'columns', function () use ($request, $import): void {
            $this->imports->chooseColumns($import, $request->columns());

            if ($request->filled('save_as')) {
                $this->mapping->save($request->validated('save_as'), $import->mapping['headers'], $request->columns(), $request->user());
            }
        });
    }

    public function values(Import $import): View|RedirectResponse
    {
        return $this->editable($import, fn () => empty($import->mapping['columns'])
            ? redirect()->route('imports.columns', $import)
            : view('imports.values', [
                'import' => $import,
                'groups' => collect(ImportField::matched())
                    ->filter(fn (ImportField $field) => ! empty($import->mapping['distinct'][$field->value]))
                    ->map(fn (ImportField $field) => ['field' => $field, 'values' => $import->mapping['distinct'][$field->value], 'options' => $this->mapping->options($field), 'chosen' => $import->mapping['values'][$field->value]]),
            ]));
    }

    public function updateValues(ImportValuesRequest $request, Import $import): RedirectResponse
    {
        return $this->step('imports.preview', $import, 'home_site', fn () => $this->imports->chooseValues($import, $request->values()));
    }

    public function preview(Import $import): View|RedirectResponse
    {
        return $this->checked($import, 'imports.preview');
    }

    public function data(TableRequest $request, Import $import, ImportRowTable $table): JsonResponse
    {
        Gate::authorize('view', $import);

        return response()->json($table->data($request, $import));
    }

    public function errors(Import $import, ImportErrorFile $file): StreamedResponse
    {
        Gate::authorize('view', $import);

        return $file->download($import);
    }

    public function confirm(Import $import): View|RedirectResponse
    {
        return $this->checked($import, 'imports.confirm');
    }

    public function policy(ImportPolicyRequest $request, Import $import): RedirectResponse
    {
        try {
            $this->imports->choosePolicy($import, $request->policy());
        } catch (ImportRejected $exception) {
            return redirect()->route('imports.show', $import)->with('error', $exception->getMessage());
        }

        return back();
    }

    public function start(Request $request, Import $import): RedirectResponse
    {
        Gate::authorize('update', $import);

        return $this->run($import, fn () => $this->writer->start($import, $request->user()));
    }

    public function undo(Request $request, Import $import): RedirectResponse
    {
        Gate::authorize('update', $import);

        return $this->run($import, fn () => $this->writer->startUndo($import, $request->user()));
    }

    private function run(Import $import, callable $action): RedirectResponse
    {
        try {
            $action();
        } catch (ImportRejected $exception) {
            return redirect()->route('imports.show', $import)->with('error', $exception->getMessage());
        }

        return redirect()->route('imports.show', $import);
    }

    /** Page d'une étape de saisie, ou retour au résultat si l'import est fini. */
    private function editable(Import $import, callable $page): View|RedirectResponse
    {
        Gate::authorize('update', $import);

        try {
            $this->imports->assertEditable($import);
        } catch (ImportRejected) {
            return redirect()->route('imports.show', $import);
        }

        return $page();
    }

    /** Étapes 4 et 5 : les lignes ont été contrôlées. */
    private function checked(Import $import, string $view): View|RedirectResponse
    {
        return $this->editable($import, function () use ($import, $view): View|RedirectResponse {
            if (! in_array($import->status, [ImportStatus::Validated, ImportStatus::Failed], true)) {
                return redirect()->route('imports.show', $import);
            }

            $rows = $import->rows()->get(['id', 'import_id', 'status', 'employee_id']);

            return view($view, [
                'import' => $import,
                'counts' => collect([ImportRowStatus::ToCreate, ImportRowStatus::ToUpdate, ImportRowStatus::Duplicate, ImportRowStatus::Error])
                    ->mapWithKeys(fn (ImportRowStatus $status) => [$status->value => $rows->where('status', $status)->count()]),
                'existing' => $rows->whereNotNull('employee_id')->count(),
                'policies' => [DuplicatePolicy::Skip->value => 'Les ignorer', DuplicatePolicy::Update->value => 'Les mettre à jour'],
            ]);
        });
    }

    private function step(string $next, Import $import, string $field, callable $action): RedirectResponse
    {
        try {
            $action();
        } catch (ImportRejected $exception) {
            return back()->withInput()->withErrors([$field => $exception->getMessage()]);
        }

        return redirect()->route($next, $import);
    }
}
