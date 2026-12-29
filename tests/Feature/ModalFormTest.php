<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ContractType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Les formulaires courts s'ouvrent dans une fenêtre et s'envoient en arrière-plan (public/js/app.js). */
class ModalFormTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('forms')]
    public function test_errors_come_back_as_json_and_success_as_a_redirect(string $list, string $create, string $store, array $data, string $field): void
    {
        $business = $this->newBusiness();
        $this->actingAsRole(Role::Admin, $business);

        $this->get($list)->assertOk()->assertSee('data-modal', false)->assertSee($create, false);
        $this->get($create, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('app-form', false);

        $this->postJson($store, ['business_id' => $business->id, ...$data, $field => ''])->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
        $this->postJson($store, ['business_id' => $business->id + 1, ...$data])->assertConflict();
        $this->postJson($store, ['business_id' => $business->id, ...$data])->assertRedirect($list);
        // Le message attend la page rechargée.
        $this->get($list)->assertSee('data-toast', false);
    }

    public static function forms(): array
    {
        return [
            'contrat' => ['/contrats', '/contrats/creer', '/contrats', ['name' => 'CDI 24 h', 'weekly_hours' => '24', 'monthly_hours' => '104', 'is_active' => 1], 'name'],
            'modèle' => ['/modeles-creneaux', '/modeles-creneaux/creer', '/modeles-creneaux', ['name' => 'Midi', 'starts_at_time' => '11:00', 'ends_at_time' => '15:00', 'break_minutes' => 0, 'is_active' => 1], 'starts_at_time'],
            'invitation' => ['/parametres/utilisateurs', '/parametres/utilisateurs/inviter', '/parametres/utilisateurs', ['name' => 'Léa Martin', 'email' => 'lea@example.com', 'role' => 'grh'], 'role'],
        ];
    }

    public function test_only_people_who_may_edit_get_the_window(): void
    {
        $business = $this->newBusiness();
        $this->actingAsRole(Role::Planificateur, $business)->get('/contrats')->assertOk()->assertDontSee('data-modal', false);

        $type = $this->inBusiness($business, fn () => ContractType::first());
        $this->putJson("/contrats/{$type->id}", ['business_id' => $business->id])->assertForbidden();
    }
}
