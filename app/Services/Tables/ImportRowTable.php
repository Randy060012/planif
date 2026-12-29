<?php

namespace App\Services\Tables;

use App\Enums\ImportRowStatus;
use App\Http\Requests\TableRequest;
use App\Models\Import;
use App\Models\ImportRow;
use App\Services\Import\ImportText;
use Illuminate\Support\Facades\Blade;

/**
 * Lignes d'un import, toujours lues par la relation de l'import cloisonné.
 */
class ImportRowTable
{
    /**
     * @return array<string, mixed>
     */
    public function data(TableRequest $request, Import $import): array
    {
        $query = $import->rows();

        foreach (explode(' ', ImportText::key((string) $request->input('search.value'))) as $word) {
            if ($word !== '') {
                $query->where('normalized_data->search', 'like', "%{$word}%");
            }
        }

        if ($site = $request->filter(3)) {
            $query->where('normalized_data->site', $site);
        }

        if ($label = $request->filter(5)) {
            $query->whereIn('status', array_filter(ImportRowStatus::cases(), fn (ImportRowStatus $status) => $status->badge()[0] === $label));
        }

        $filtered = $query->count();
        $direction = $request->sortDirection();

        match ($request->sortColumn()) {
            1 => $query->orderBy('normalized_data->matricule', $direction),
            2 => $query->orderBy('normalized_data->last_name', $direction),
            3 => $query->orderBy('normalized_data->site', $direction),
            5 => $query->orderBy('status', $direction),
            default => $query->orderBy('row_number', $request->sortColumn() === 0 ? $direction : 'asc'),
        };

        return [
            'draw' => $request->integer('draw'),
            'recordsTotal' => $import->rows()->count(),
            'recordsFiltered' => $filtered,
            'data' => $query->orderBy('row_number')->offset($request->offset())->limit($request->limit())->get()->map($this->row(...))->all(),
        ];
    }

    /**
     * @return list<string> cellules HTML, chaque valeur échappée
     */
    private function row(ImportRow $row): array
    {
        $data = $row->normalized_data;
        [$label, $kind, $symbol] = $row->status->badge();

        return [
            (string) $row->row_number,
            e($data['matricule'] ?? ($row->status === ImportRowStatus::ToCreate ? 'Généré' : '')),
            '<b>'.e(trim("{$data['first_name']} {$data['last_name']}")).'</b>',
            e($data['site']),
            e($data['contract']),
            Blade::render('<x-badge :kind="$kind" :symbol="$symbol">{{ $label }}</x-badge>', compact('label', 'kind', 'symbol')),
            e(implode(' ', $row->messages ?? [])),
        ];
    }
}
