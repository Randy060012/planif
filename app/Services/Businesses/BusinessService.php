<?php

namespace App\Services\Businesses;

use App\Models\Business;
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

            $this->settings->createDefaults($business, $phonePrefix);

            $this->context->runAs($business, function () use ($business): void {
                $business->contractTypes()->createMany(config('planning.contract_types'));
                $business->shiftTemplates()->createMany(config('planning.shift_templates'));
            });

            // Journalisé sans entreprise : l'action porte sur l'entreprise elle-même.
            $this->audit->log('business.created', $business, new: $attributes);

            return $business;
        });
    }
}
