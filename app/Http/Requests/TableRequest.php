<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Requête d'une table interactive traitée par le serveur (protocole DataTables).
 */
class TableRequest extends FormRequest
{
    private const MAX_ROWS = 50;

    /** Le droit est vérifié par la policy dans chaque contrôleur. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'draw' => ['sometimes', 'integer', 'min:0'],
            'start' => ['sometimes', 'integer', 'min:0'],
            'length' => ['sometimes', 'integer'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'order.0.column' => ['nullable', 'integer', 'min:0'],
            'order.0.dir' => ['nullable', 'in:asc,desc'],
            'columns' => ['sometimes', 'array', 'max:20'],
            'columns.*.search.value' => ['nullable', 'string', 'max:190'],
        ];
    }

    /**
     * Mots cherchés, prêts pour un LIKE.
     *
     * @return list<string>
     */
    public function terms(): array
    {
        $words = preg_split('/\s+/u', trim((string) $this->input('search.value')), -1, PREG_SPLIT_NO_EMPTY);

        return array_map(fn (string $word) => '%'.addcslashes($word, '%_\\').'%', array_slice($words, 0, 6));
    }

    public function filter(int $column): ?string
    {
        $value = (string) $this->input("columns.{$column}.search.value");

        return $value === '' ? null : $value;
    }

    public function sortColumn(): ?int
    {
        $column = $this->input('order.0.column');

        return $column === null ? null : (int) $column;
    }

    public function sortDirection(): string
    {
        return $this->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
    }

    public function offset(): int
    {
        return max(0, $this->integer('start'));
    }

    public function limit(): int
    {
        $length = $this->integer('length', 10);

        return $length < 1 ? self::MAX_ROWS : min($length, self::MAX_ROWS);
    }
}
