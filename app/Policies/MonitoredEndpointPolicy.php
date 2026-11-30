<?php

namespace App\Policies;

use App\Models\MonitoredEndpoint;
use App\Models\User;

class MonitoredEndpointPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MonitoredEndpoint $monitoredEndpoint): bool
    {
        return $user->id === $monitoredEndpoint->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, MonitoredEndpoint $monitoredEndpoint): bool
    {
        return $user->id === $monitoredEndpoint->user_id;
    }

    public function delete(User $user, MonitoredEndpoint $monitoredEndpoint): bool
    {
        return $user->id === $monitoredEndpoint->user_id;
    }
}
