<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MonitoredEndpoint extends Model
{
    public const STATUS_UNKNOWN = 'unknown';

    public const STATUS_HEALTHY = 'healthy';

    public const STATUS_DEGRADED = 'degraded';

    public const STATUS_DOWN = 'down';

    protected $fillable = [
        'user_id',
        'name',
        'url',
        'method',
        'check_interval',
        'timeout_seconds',
        'expected_status',
        'failure_threshold',
        'latency_threshold_ms',
        'is_active',
        'current_status',
        'consecutive_failures',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'check_interval' => 'integer',
            'timeout_seconds' => 'integer',
            'expected_status' => 'integer',
            'failure_threshold' => 'integer',
            'latency_threshold_ms' => 'integer',
            'is_active' => 'boolean',
            'consecutive_failures' => 'integer',
            'last_checked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monitoringResults(): HasMany
    {
        return $this->hasMany(MonitoringResult::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function activeIncident(): HasOne
    {
        return $this->hasOne(Incident::class)
            ->whereIn('status', [Incident::STATUS_OPEN, Incident::STATUS_INVESTIGATING]);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isDue(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->last_checked_at === null) {
            return true;
        }

        return $this->last_checked_at->addSeconds($this->check_interval)->lte(now());
    }
}
