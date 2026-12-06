<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    public function ktp(Tenant $tenant): BinaryFileResponse
    {
        Gate::authorize('view', $tenant);
        abort_unless($tenant->id_photo_path && Storage::disk('local')->exists($tenant->id_photo_path), 404);

        return response()->file(Storage::disk('local')->path($tenant->id_photo_path));
    }

    public function proof(Payment $payment): BinaryFileResponse
    {
        Gate::authorize('view', $payment);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return response()->file(Storage::disk('local')->path($payment->proof_path));
    }

    public function ticketPhoto(Ticket $ticket, int $index): BinaryFileResponse
    {
        Gate::authorize('view', $ticket);
        $photos = $ticket->photos ?? [];
        $path = $photos[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }
}
