<?php

namespace Tests\Feature\Isolation;

use App\Enums\Role;
use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\Support\ProbeController;
use Tests\TestCase;

class FormBusinessGuardTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'account.active', 'business'])->post('/sonde', [ProbeController::class, 'write']);
        $this->business = Business::factory()->create();
        $this->actingAsRole(Role::Admin, $this->business);
    }

    public function test_a_form_of_the_active_business_passes_without_leaking_the_field(): void
    {
        $data = ['business_id' => $this->business->id, 'name' => 'Nord'];

        $this->post('/sonde', $data)->assertOk()->assertExactJson(['name' => 'Nord']);
        $this->postJson('/sonde', $data)->assertOk()->assertExactJson(['name' => 'Nord']);
    }

    public function test_a_form_of_another_business_is_refused(): void
    {
        $this->post('/sonde', ['business_id' => $this->business->id + 1])
            ->assertStatus(409)
            ->assertSee('L&#039;entreprise active a changé. Rechargez la page.', false);
    }

    public function test_a_form_without_the_field_is_refused(): void
    {
        $this->post('/sonde', ['name' => 'Nord'])->assertStatus(409);
        $this->post('/sonde', ['business_id' => [$this->business->id]])->assertStatus(409);
    }

    public function test_the_component_renders_the_active_business(): void
    {
        $html = $this->inBusiness($this->business, fn () => Blade::render('<x-business-field />'));

        $this->assertStringContainsString('name="business_id" value="'.$this->business->id.'"', $html);
    }
}
