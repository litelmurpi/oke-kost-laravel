<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\OwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OwnerTicketController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $properties = $owner->properties()->orderBy('id')->get();
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return view('owner.no-property');
        }

        $filter = (string) $request->query('status', 'open');
        $all = Ticket::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->with(['contract.room', 'contract.tenant', 'updates'])
            ->orderByDesc('created_at')
            ->get();

        $counts = [
            'open' => $all->where('status', '!=', 'done')->count(),
            'new' => $all->where('status', 'new')->count(),
            'in_progress' => $all->where('status', 'in_progress')->count(),
            'done' => $all->where('status', 'done')->count(),
        ];

        $shown = match ($filter) {
            'new' => $all->where('status', 'new')->values(),
            'in_progress' => $all->where('status', 'in_progress')->values(),
            'done' => $all->where('status', 'done')->values(),
            default => $all->where('status', '!=', 'done')->values(),
        };

        return view('owner.tickets.index', compact('properties', 'property', 'filter', 'counts', 'shown'));
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);
        $ticket->load(['contract.room.property', 'contract.tenant', 'updates']);

        return view('owner.tickets.show', compact('ticket'));
    }

    public function update(Request $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        Gate::authorize('update', $ticket);
        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'in:new,in_progress,done'],
        ]);

        $status = $data['status'] ?? null;
        if (! $status && $ticket->status === 'new' && ! empty(trim((string) ($data['message'] ?? '')))) {
            $status = 'in_progress';
        }

        $service->updateTicket($ticket, 'owner', $data['message'] ?? null, $status);

        $msg = match ($status) {
            'done' => 'Keluhan ditandai selesai',
            'in_progress' => $ticket->status === 'done' ? 'Keluhan dibuka kembali' : 'Tanggapan dikirim',
            default => 'Tanggapan dikirim',
        };

        return back()->with('success', $msg);
    }
}
