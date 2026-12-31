<?php

namespace App\Services\Businesses;

use App\Models\Business;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use App\Services\SettingsRepository;
use Illuminate\Support\Facades\DB;

class BusinessService
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly SettingsRepository $settings,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Crée une entreprise avec ses réglages, ses types de contrat et ses modèles
     * de créneaux de départ. Tout est créé, ou rien.
     *
     * @param  array<string, mixed>  $attributes  colonnes de `businesses`, fuseau horaire compris
     */
    public function create(array $attributes, string $phonePrefix): Business
    {
        return DB::transaction(function () use ($attributes, $phonePrefix): Business {
            $business = Business::create($attributes);

            // Les valeurs de départ ne sont pas journalisées une à une.
            $this->audit->muted(function () use ($business, $phonePrefix): void {
                $this->settings->createDefaults($business, $phonePrefix);

                $this->context->runAs($business, function () use ($business): void {
                    $business->contractTypes()->createMany(config('planning.contract_types'));
                    $business->shiftTemplates()->createMany(config('planning.shift_templates'));
                });
            });

            return $business;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Business $business, array $attributes, string $phonePrefix, User $by): void
    {
        DB::transaction(function () use ($business, $attributes, $phonePrefix, $by): void {
            $business->update($attributes);
            $this->context->runAs($business, fn () => $this->updateSettings([SettingsRepository::PHONE_PREFIX => $phonePrefix], $by));
        });
    }

    /**
     * Enregistre les réglages modifiés de l'entreprise active et journalise
     * uniquement les différences.
     *
     * @param  array<string, mixed>  $values
     */
    public function updateSettings(array $values, User $by): void
    {
        DB::transaction(function () use ($values, $by): void {
            $business = $this->context->business();
            [$old, $new] = [[], []];

            if (isset($values['timezone'])) {
                if ($values['timezone'] !== $business->timezone) {
                    [$old['timezone'], $new['timezone']] = [$business->timezone, $values['timezone']];
                    $this->audit->muted(fn () => $business->update(['timezone' => $values['timezone']]));
                }

                unset($values['timezone']);
            }

            foreach ($values as $key => $value) {
                $previous = $this->settings->get($key);
                $this->settings->set($key, $value, $by);
                $current = $this->settings->get($key);

                if ($current !== $previous) {
                    [$old[$key], $new[$key]] = [$previous, $current];
                }
            }

            if ($new !== []) {
                $this->audit->log('settings_updated', $business, $old, $new, $business);
            }
        });
    }
}
