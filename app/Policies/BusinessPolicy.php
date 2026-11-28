<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    public function operate(User $user, Business $business): bool
    {
        return $user->active && $business->status === 'active' && $user->business_id === $business->id && in_array($user->role, ['owner', 'manager', 'staff'], true);
    }

    public function manage(User $user, Business $business): bool
    {
        return $this->operate($user, $business) && $user->role === 'owner';
    }
}
