<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\User;

class IncidentPolicy
{
    public function view(User $user, Incident $incident): bool
    {
        return $user->id === $incident->monitoredEndpoint->user_id;
    }

    public function update(User $user, Incident $incident): bool
    {
        return $user->id === $incident->monitoredEndpoint->user_id;
    }
}
