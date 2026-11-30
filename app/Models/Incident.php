<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Incident extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_INVESTIGATING = 'investigating';

    public const STATUS_RESOLVED = 'resolved';

    public const SEVERITY_WARNING = 'warning';

    public const SEVERITY_CRITICAL = 'critical';

    protected $fillable = [
        'monitored_endpoint_id',
        'title',
        'status',
        'severity',
        'error_summary',
        'consecutive_failures',
        'timeline',
        'opened_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'consecutive_failures' => 'integer',
            'timeline' => 'array',
            'opened_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function monitoredEndpoint(): BelongsTo
    {
        return $this->belongsTo(MonitoredEndpoint::class);
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(IncidentAnalysis::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_INVESTIGATING]);
    }
}
