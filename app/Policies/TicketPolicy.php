<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isOwner()) {
            return $ticket->contract?->room?->property?->owner_id === $user->owner?->id;
        }
        if ($user->isTenant()) {
            return $ticket->contract?->tenant_id === $user->tenant?->id;
        }

        return false;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
