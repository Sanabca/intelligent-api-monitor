<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MonitoringResultResource;
use App\Models\MonitoredEndpoint;
use App\Models\MonitoringResult;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class MonitoringResultController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, MonitoredEndpoint $endpoint): AnonymousResourceCollection
    {
        $this->authorize('view', $endpoint);

        $validated = $request->validate([
            'status' => ['sometimes', 'string', Rule::in([
                MonitoringResult::STATUS_HEALTHY,
                MonitoringResult::STATUS_DEGRADED,
                MonitoringResult::STATUS_FAILED,
            ])],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $endpoint->monitoringResults()
            ->orderByDesc('checked_at');

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (isset($validated['from'])) {
            $query->where('checked_at', '>=', $validated['from']);
        }

        if (isset($validated['to'])) {
            $query->where('checked_at', '<=', $validated['to']);
        }

        $results = $query->paginate($validated['per_page'] ?? 20);

        return MonitoringResultResource::collection($results);
    }
}
