<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentAnalysis extends Model
{
    protected $fillable = [
        'incident_id',
        'summary',
        'root_causes',
        'recommended_actions',
        'severity_assessment',
        'confidence',
        'retrieved_context',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'root_causes' => 'array',
            'recommended_actions' => 'array',
            'retrieved_context' => 'array',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
