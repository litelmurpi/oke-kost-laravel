<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TenantTicketController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;
        $tickets = $tenant
            ? Ticket::whereHas('contract', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->with(['contract.room', 'contract.tenant', 'updates'])
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $hasActive = $tenant?->activeContract()->exists() ?? false;

        return view('tenant.tickets.index', compact('tickets', 'hasActive'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $tenant = $request->user()->tenant;
        if (! $tenant?->activeContract()->exists()) {
            return redirect()->route('tenant.tickets.index')->with('error', 'Keluhan hanya bisa dikirim saat masih menyewa.');
        }

        return view('tenant.tickets.create', [
            'categories' => TicketService::CATEGORY_LABELS,
        ]);
    }

    public function store(Request $request, TicketService $service): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $data = $request->validate([
            'category' => ['required', 'in:air,listrik,internet,kebersihan,fasilitas,lainnya'],
            'title' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['required', 'string', 'min:5', 'max:500'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'title.required' => 'Isi judul keluhan.',
            'description.required' => 'Jelaskan keluhan secara singkat.',
            'photos.*.mimes' => 'Foto keluhan harus JPG atau PNG.',
            'photos.*.max' => 'Ukuran tiap foto maksimal 2 MB.',
        ]);

        $paths = [];
        foreach ($request->file('photos', []) as $file) {
            $paths[] = MediaStorage::storePrivate($file, 'complaints');
        }

        $ticket = $service->createTicket($tenant, $data['category'], $data['title'], $data['description'], $paths);

        return redirect()->route('tenant.tickets.show', $ticket)->with('success', 'Keluhan terkirim');
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);
        $ticket->load(['contract.room', 'contract.tenant', 'updates']);

        return view('tenant.tickets.show', compact('ticket'));
    }

    public function update(Request $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        Gate::authorize('update', $ticket);
        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'reopen' => ['nullable', 'boolean'],
        ]);

        $status = $request->boolean('reopen') ? 'in_progress' : null;
        $service->updateTicket($ticket, 'tenant', $data['message'] ?? null, $status);

        return back()->with('success', $status ? 'Keluhan dibuka kembali' : 'Pesan terkirim');
    }
}
