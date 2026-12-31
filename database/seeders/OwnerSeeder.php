<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Crée le compte propriétaire à partir du fichier .env. Relancé, il ne modifie
 * pas un propriétaire existant.
 */
class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('is_owner', true)->exists()) {
            return;
        }

        $data = [
            'name' => config('planning.seed.owner_name'),
            'email' => mb_strtolower((string) config('planning.seed.owner_email')),
            'password' => config('planning.seed.owner_password'),
        ];

        $valid = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', Password::defaults()],
        ])->passes();

        if (! $valid) {
            throw new RuntimeException('Renseignez OWNER_NAME, OWNER_EMAIL et OWNER_PASSWORD (10 caractères minimum) dans le fichier .env, puis relancez la commande.');
        }

        $owner = new User($data);
        $owner->is_owner = true;
        $owner->save();
    }
}
