<?php

namespace App\Policies;

use App\Models\ExecutionHistory;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ExecutionHistoryPolicy
{
    public function view(User $user, ExecutionHistory $history): Response
    {
        return $user->id === $history->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
