<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function view(User $user, Tenant $tenant): bool
    {
        if ($user->isOwner()) {
            return $tenant->owner_id === $user->owner?->id;
        }
        if ($user->isTenant()) {
            return $tenant->id === $user->tenant?->id;
        }

        return false;
    }
}
