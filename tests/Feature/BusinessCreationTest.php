<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Services\Businesses\BusinessService;
use App\Services\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class BusinessCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_business_gets_its_contracts_templates_and_settings(): void
    {
        $business = $this->create('A');

        $this->inBusiness($business, function () use ($business): void {
            $this->assertEquals(
                ['Stagiaire' => '20.00', 'CDD' => '35.00', 'CDI' => '35.00'],
                $business->contractTypes()->pluck('weekly_hours', 'name')->all(),
            );
            $this->assertSame(['Matin', 'Soir', 'Nuit'], $business->shiftTemplates()->orderBy('id')->pluck('name')->all());

            $settings = app(SettingsRepository::class);
            $this->assertCount(count(config('planning.settings')) + 1, $settings->all());
            $this->assertSame('+33', $settings->get(SettingsRepository::PHONE_PREFIX));
            $this->assertSame(10, $settings->integer('max_daily_hours'));
            $this->assertFalse($settings->boolean('quota_overrun_blocking'));
        });

        $log = AuditLog::sole();
        $this->assertSame('created', $log->action);
        $this->assertSame('businesses', $log->entity_type);
        $this->assertNull($log->business_id);
        $this->assertSame($business->id, $log->entity_id);
    }

    public function test_a_setting_changes_in_one_business_only(): void
    {
        [$a, $b] = [$this->create('A'), $this->create('B')];
        $settings = app(SettingsRepository::class);

        $this->inBusiness($a, function () use ($settings): void {
            $settings->set('max_daily_hours', 12);
            $settings->set('quota_overrun_blocking', true);
        });

        $this->assertSame(12, $this->inBusiness($a, fn () => $settings->integer('max_daily_hours')));
        $this->assertTrue($this->inBusiness($a, fn () => $settings->boolean('quota_overrun_blocking')));
        $this->assertSame(10, $this->inBusiness($b, fn () => $settings->integer('max_daily_hours')));
        $this->assertFalse($this->inBusiness($b, fn () => $settings->boolean('quota_overrun_blocking')));
    }

    public function test_an_unknown_setting_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->inBusiness($this->create('A'), fn () => app(SettingsRepository::class)->set('inconnu', 1));
    }

    public function test_the_audit_log_is_append_only(): void
    {
        $this->create('A');

        $this->expectException(LogicException::class);

        AuditLog::sole()->update(['action' => 'autre']);
    }

    private function create(string $code): Business
    {
        return app(BusinessService::class)->create(
            ['name' => "Entreprise {$code}", 'code' => $code, 'timezone' => 'Europe/Paris'],
            '+33',
        );
    }
}
