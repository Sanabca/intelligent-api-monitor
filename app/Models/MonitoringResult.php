<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringResult extends Model
{
    public const STATUS_HEALTHY = 'healthy';

    public const STATUS_DEGRADED = 'degraded';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'monitored_endpoint_id',
        'status',
        'http_status',
        'response_time_ms',
        'error_message',
        'response_metadata',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'response_time_ms' => 'integer',
            'response_metadata' => 'array',
            'checked_at' => 'datetime',
        ];
    }

    public function monitoredEndpoint(): BelongsTo
    {
        return $this->belongsTo(MonitoredEndpoint::class);
    }
}
