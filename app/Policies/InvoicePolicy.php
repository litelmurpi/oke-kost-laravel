<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->isOwner()) {
            return $invoice->contract?->room?->property?->owner_id === $user->owner?->id;
        }
        if ($user->isTenant()) {
            return $invoice->contract?->tenant_id === $user->tenant?->id;
        }

        return false;
    }

    public function manage(User $user, Invoice $invoice): bool
    {
        return $user->isOwner() && $invoice->contract?->room?->property?->owner_id === $user->owner?->id;
    }
}
