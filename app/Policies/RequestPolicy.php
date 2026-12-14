<?php

namespace App\Policies;

use App\Request;
use App\User;

class RequestPolicy
{
    public function delete(User $user, Request $request): bool
    {
        return $user->is_super_admin == 1
            || ($request->user_id == $user->id && $request->is_proved == 0);
    }
}
