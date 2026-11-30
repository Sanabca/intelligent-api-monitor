<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateIncidentRequest;
use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use App\Services\DashboardService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class IncidentController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'string', Rule::in([
                Incident::STATUS_OPEN,
                Incident::STATUS_INVESTIGATING,
                Incident::STATUS_RESOLVED,
            ])],
            'monitored_endpoint_id' => ['sometimes', 'integer'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Incident::query()
            ->with('monitoredEndpoint')
            ->whereHas('monitoredEndpoint', fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderByDesc('opened_at');

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (isset($validated['monitored_endpoint_id'])) {
            $query->where('monitored_endpoint_id', $validated['monitored_endpoint_id']);
        }

        return IncidentResource::collection($query->paginate($validated['per_page'] ?? 15));
    }

    public function show(Incident $incident): IncidentResource
    {
        $this->authorize('view', $incident);

        $incident->load(['monitoredEndpoint', 'analysis']);

        return new IncidentResource($incident);
    }

    public function update(UpdateIncidentRequest $request, Incident $incident): IncidentResource
    {
        $this->authorize('update', $incident);

        $validated = $request->validated();
        $newStatus = $validated['status'];

        $timeline = $incident->timeline ?? [];
        $timeline[] = [
            'event' => $newStatus === Incident::STATUS_RESOLVED ? 'resolved' : 'status_changed',
            'message' => $validated['note'] ?? "Status changed from {$incident->status} to {$newStatus}.",
            'timestamp' => now()->toIso8601String(),
        ];

        $incident->update([
            'status' => $newStatus,
            'resolved_at' => $newStatus === Incident::STATUS_RESOLVED
                ? ($incident->resolved_at ?? now())
                : null,
            'timeline' => $timeline,
        ]);

        DashboardService::invalidateForUser($request->user()->id);

        return new IncidentResource($incident->refresh()->load(['monitoredEndpoint', 'analysis']));
    }
}
