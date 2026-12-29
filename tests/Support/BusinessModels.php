<?php

namespace Tests\Support;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

final class BusinessModels
{
    /**
     * Tous les modèles de l'application.
     *
     * @return list<class-string<Model>>
     */
    public static function all(): array
    {
        return array_map(
            fn (string $file) => 'App\\Models\\'.basename($file, '.php'),
            glob(__DIR__.'/../../app/Models/*.php'),
        );
    }

    /**
     * Modèles cloisonnés par entreprise, trouvés par leur trait : un nouveau
     * modèle est donc couvert sans toucher aux tests.
     *
     * @return array<string, array{class-string<Model>}>
     */
    public static function scoped(): array
    {
        $cases = [];

        foreach (self::all() as $class) {
            if (in_array(BelongsToBusiness::class, class_uses_recursive($class), true)) {
                $cases[class_basename($class)] = [$class];
            }
        }

        return $cases;
    }
}
