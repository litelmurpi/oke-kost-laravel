<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        if ($user->isOwner()) {
            return $payment->invoice?->contract?->room?->property?->owner_id === $user->owner?->id;
        }
        if ($user->isTenant()) {
            return $payment->invoice?->contract?->tenant_id === $user->tenant?->id;
        }

        return false;
    }

    public function review(User $user, Payment $payment): bool
    {
        return $user->isOwner() && $payment->invoice?->contract?->room?->property?->owner_id === $user->owner?->id;
    }
}
