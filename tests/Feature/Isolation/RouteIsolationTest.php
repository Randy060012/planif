<?php

namespace Tests\Feature\Isolation;

use App\Models\Business;
use App\Models\Concerns\BelongsToBusiness;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\BusinessModels;
use Tests\Support\ProbeController;
use Tests\TestCase;

/**
 * Test générique : sur chaque route dont un paramètre est une donnée
 * d'entreprise, l'identifiant d'une autre entreprise répond 404. Les nouvelles
 * routes sont couvertes d'office.
 */
class RouteIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'account.active', 'business'])->group(function (): void {
            foreach (array_keys(BusinessModels::scoped()) as $name) {
                $method = Str::camel($name);
                Route::get("/sonde/{$method}/{record}", [ProbeController::class, $method]);
                Route::put("/sonde/{$method}/{record}", [ProbeController::class, $method]);
            }
        });
    }

    public function test_a_record_of_another_business_answers_404_on_every_route(): void
    {
        [$a, $b] = Business::factory()->count(2)->create();
        // Le propriétaire a tous les droits : seul le cloisonnement peut refuser.
        $owner = User::factory()->owner()->create();
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $models = $this->businessParameters($route);

            if ($models === []) {
                continue;
            }

            $this->assertContains('business', $route->gatherMiddleware(), "{$route->uri()} n'est pas dans le groupe « business ».");

            $foreign = $this->inBusiness($b, fn () => array_map(fn (string $class) => $class::factory()->create()->getKey(), $models));
            $uri = '/'.preg_replace_callback('/\{(\w+)\??\}/', fn (array $m) => $foreign[$m[1]] ?? 1, $route->uri());

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $this->actingAs($owner)
                    ->withSession(['active_business_id' => $a->id])
                    ->call($method, $uri, ['business_id' => $a->id])
                    ->assertNotFound();
                $checked++;
            }
        }

        $this->assertGreaterThanOrEqual(2 * count(BusinessModels::scoped()), $checked);
    }

    public function test_a_record_of_the_active_business_is_served(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->owner()->create();

        foreach (BusinessModels::scoped() as $name => [$class]) {
            $record = $this->inBusiness($business, fn () => $class::factory()->create());

            $this->actingAs($owner)
                ->get('/sonde/'.Str::camel($name)."/{$record->id}")
                ->assertOk()
                ->assertSee("vu {$record->id}");
        }
    }

    /**
     * @return array<string, class-string<Model>> paramètre => modèle cloisonné
     */
    private function businessParameters(RoutingRoute $route): array
    {
        $models = [];

        foreach ($route->signatureParameters(['subClass' => Model::class]) as $parameter) {
            $class = $parameter->getType()->getName();

            if (in_array(BelongsToBusiness::class, class_uses_recursive($class), true)) {
                $models[$parameter->getName()] = $class;
            }
        }

        return $models;
    }
}
