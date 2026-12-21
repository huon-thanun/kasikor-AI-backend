<?php

namespace App\Policies;

use App\Models\ScanHistory;
use App\Models\User;

class ScanHistoryPolicy
{
    public function view(User $user, ScanHistory $scanHistory): bool
    {
        return (int) $user->getKey() === (int) $scanHistory->user_id;
    }

    public function update(User $user, ScanHistory $scanHistory): bool
    {
        return (int) $user->getKey() === (int) $scanHistory->user_id;
    }

    public function delete(User $user, ScanHistory $scanHistory): bool
    {
        return (int) $user->getKey() === (int) $scanHistory->user_id;
    }
}
