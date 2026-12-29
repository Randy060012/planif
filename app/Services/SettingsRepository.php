<?php

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use InvalidArgumentException;

/**
 * Seul point d'accès à la table `settings`, toujours pour l'entreprise active.
 */
class SettingsRepository
{
    public const PHONE_PREFIX = 'phone_prefix';

    public function __construct(private readonly BusinessContext $context) {}

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->context->business()->settings()->pluck('value', 'key')->all();
    }

    public function get(string $key): string
    {
        $this->assertKnown($key);

        return $this->context->business()->settings()->where('key', $key)->firstOrFail()->value;
    }

    public function integer(string $key): int
    {
        return (int) $this->get($key);
    }

    public function float(string $key): float
    {
        return (float) $this->get($key);
    }

    public function boolean(string $key): bool
    {
        return $this->get($key) === '1';
    }

    public function set(string $key, string|int|float|bool $value, ?User $by = null): void
    {
        $this->assertKnown($key);

        $setting = $this->context->business()->settings()->firstOrNew(['key' => $key]);
        $serialized = is_bool(config("planning.settings.{$key}")) ? $this->serialize((bool) $value) : $this->serialize($value);

        if (! $setting->exists || $setting->value !== $serialized) {
            $setting->fill(['value' => $serialized, 'updated_by' => $by?->getKey()])->save();
        }
    }

    /**
     * Copie les valeurs de départ dans une entreprise qui vient d'être créée.
     */
    public function createDefaults(Business $business, string $phonePrefix): void
    {
        $defaults = [...config('planning.settings'), self::PHONE_PREFIX => $phonePrefix];

        foreach ($defaults as $key => $value) {
            $business->settings()->create(['key' => $key, 'value' => $this->serialize($value)]);
        }
    }

    private function assertKnown(string $key): void
    {
        if ($key !== self::PHONE_PREFIX && ! array_key_exists($key, config('planning.settings'))) {
            throw new InvalidArgumentException("Réglage inconnu : {$key}.");
        }
    }

    private function serialize(string|int|float|bool $value): string
    {
        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }
}
