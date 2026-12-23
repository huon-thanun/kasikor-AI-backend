<?php

namespace App\Policies;

use App\Models\Scan;
use App\Models\User;

class ScanPolicy
{
    public function view(User $user, Scan $scan): bool
    {
        return (int) $user->getKey() === (int) $scan->user_id;
    }

    public function update(User $user, Scan $scan): bool
    {
        return (int) $user->getKey() === (int) $scan->user_id;
    }

    public function delete(User $user, Scan $scan): bool
    {
        return (int) $user->getKey() === (int) $scan->user_id;
    }
}
