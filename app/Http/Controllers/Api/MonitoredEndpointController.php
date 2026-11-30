<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMonitoredEndpointRequest;
use App\Http\Requests\UpdateMonitoredEndpointRequest;
use App\Http\Resources\MonitoredEndpointResource;
use App\Models\MonitoredEndpoint;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MonitoredEndpointController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): AnonymousResourceCollection
    {
        $endpoints = $request->user()
            ->monitoredEndpoints()
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return MonitoredEndpointResource::collection($endpoints);
    }

    public function store(StoreMonitoredEndpointRequest $request): JsonResponse
    {
        $endpoint = $request->user()->monitoredEndpoints()->create($request->validated());

        return (new MonitoredEndpointResource($endpoint->refresh()))
            ->response()
            ->setStatusCode(201);
    }

    public function show(MonitoredEndpoint $endpoint): MonitoredEndpointResource
    {
        $this->authorize('view', $endpoint);

        return new MonitoredEndpointResource($endpoint);
    }

    public function update(UpdateMonitoredEndpointRequest $request, MonitoredEndpoint $endpoint): MonitoredEndpointResource
    {
        $this->authorize('update', $endpoint);

        $endpoint->update($request->validated());

        return new MonitoredEndpointResource($endpoint->refresh());
    }

    public function destroy(MonitoredEndpoint $endpoint): JsonResponse
    {
        $this->authorize('delete', $endpoint);

        $endpoint->delete();

        return response()->json(['message' => 'Endpoint deleted']);
    }
}
