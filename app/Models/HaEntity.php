<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HaEntity extends Model
{
    /** Domains that support turn_on / turn_off like Home Assistant. */
    public const TOGGLEABLE_DOMAINS = [
        'light',
        'switch',
        'fan',
        'input_boolean',
        'cover',
        'media_player',
        'climate',
        'lock',
        'siren',
        'valve',
    ];

    protected $fillable = [
        'entity_id',
        'domain',
        'friendly_name',
        'platform',
        'device_id',
        'area_id',
        'state',
        'attributes',
        'labels',
        'disabled',
        'raw',
        'state_changed_at',
    ];

    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'labels' => 'array',
            'raw' => 'array',
            'disabled' => 'boolean',
            'state_changed_at' => 'datetime',
        ];
    }

    public function isToggleable(): bool
    {
        return in_array((string) $this->domain, self::TOGGLEABLE_DOMAINS, true);
    }

    public function isOn(): bool
    {
        $state = strtolower((string) $this->state);

        return in_array($state, ['on', 'open', 'playing', 'home', 'unlocked', 'heat', 'cool'], true);
    }

    public function isOff(): bool
    {
        $state = strtolower((string) $this->state);

        return in_array($state, ['off', 'closed', 'idle', 'away', 'locked'], true);
    }

    public function stateBadgeClasses(): string
    {
        $state = strtolower((string) $this->state);

        return match (true) {
            in_array($state, ['on', 'open', 'playing', 'home', 'unlocked', 'heat', 'cool'], true)
                => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/35',
            in_array($state, ['off', 'closed', 'idle', 'away', 'locked'], true)
                => 'bg-surface-800 text-surface-300 border-surface-600',
            in_array($state, ['unavailable', 'unknown'], true)
                => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            default => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
        };
    }

    public function displayState(): string
    {
        $state = (string) ($this->state ?? '');
        if ($state === '') {
            // Sonoff "Action" sensors and similar often have an empty HA state.
            return '—';
        }

        return $state;
    }
}
