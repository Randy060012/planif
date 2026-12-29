<?php

namespace Tests\Feature\Isolation;

use App\Exceptions\BusinessMismatchException;
use App\Exceptions\NoActiveBusinessException;
use App\Models\Business;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use RuntimeException;
use Tests\Support\BusinessModels;
use Tests\TestCase;

class BusinessScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_model_with_a_business_id_is_scoped(): void
    {
        // Exceptions prévues par le TRD, section 3.
        $exceptions = ['BusinessUser', 'Setting', 'AuditLog'];
        $scoped = array_keys(BusinessModels::scoped());

        foreach (BusinessModels::all() as $class) {
            $name = class_basename($class);

            if (Schema::hasColumn((new $class)->getTable(), 'business_id') && ! in_array($name, $exceptions, true)) {
                $this->assertContains($name, $scoped, "{$name} porte business_id sans le trait BelongsToBusiness.");
            }
        }

        $this->assertCount(8, $scoped);
    }

    #[DataProviderExternal(BusinessModels::class, 'scoped')]
    public function test_reads_are_limited_to_the_active_business(string $class): void
    {
        [$a, $b] = Business::factory()->count(2)->create();
        $mine = $this->inBusiness($a, fn () => $class::factory()->create());
        $other = $this->inBusiness($b, fn () => $class::factory()->create());

        $this->assertSame($a->id, $mine->business_id);

        $this->inBusiness($a, function () use ($class, $mine, $other): void {
            $this->assertNotNull($class::find($mine->id));
            $this->assertNull($class::find($other->id));
            $this->assertFalse($class::query()->pluck('id')->contains($other->id));
        });
    }

    #[DataProviderExternal(BusinessModels::class, 'scoped')]
    public function test_reading_without_an_active_business_fails(string $class): void
    {
        $this->expectException(NoActiveBusinessException::class);

        $class::query()->get();
    }

    public function test_creating_without_an_active_business_fails(): void
    {
        $this->expectException(NoActiveBusinessException::class);

        Site::create(['name' => 'Nord', 'code' => 'N']);
    }

    public function test_writing_in_another_business_is_refused(): void
    {
        [$a, $b] = Business::factory()->count(2)->create();
        $site = $this->inBusiness($b, fn () => Site::factory()->create());

        $attempts = [
            fn () => Site::factory()->create(['business_id' => $b->id]),
            fn () => $site->update(['name' => 'Pirate']),
            fn () => $site->delete(),
        ];

        foreach ($attempts as $attempt) {
            try {
                $this->inBusiness($a, $attempt);
                $this->fail('Une écriture dans une autre entreprise a été acceptée.');
            } catch (BusinessMismatchException) {
                $this->assertDatabaseHas('sites', ['id' => $site->id, 'business_id' => $b->id]);
            }
        }

        $this->assertDatabaseCount('sites', 1);
        $this->assertDatabaseMissing('sites', ['name' => 'Pirate']);
    }

    public function test_run_as_restores_the_previous_business_even_after_an_error(): void
    {
        [$a, $b] = Business::factory()->count(2)->create();

        $this->inBusiness($a, function () use ($a, $b): void {
            try {
                $this->inBusiness($b, fn () => throw new RuntimeException);
            } catch (RuntimeException) {
            }

            $this->assertSame($a->id, $this->context()->id());
        });

        $this->assertFalse($this->context()->hasBusiness());
    }
}
