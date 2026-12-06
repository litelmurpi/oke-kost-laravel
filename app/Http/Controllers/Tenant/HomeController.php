<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Ticket;
use App\Services\BillingService;
use App\Services\ContractSchedule;
use App\Services\OccupancyService;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function home(Request $request, BillingService $billing, ContractSchedule $schedule): View
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $today = Clock::today();

        if ($tenant) {
            $billing->runBilling($today, $tenant->owner_id);
        }

        $contract = $tenant?->activeContract()->with('room.property')->first();
        $property = $contract?->room?->property;
        $room = $contract?->room;

        $allInvoices = $tenant
            ? Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->where('status', '!=', 'void')
                ->with(['items', 'payments', 'contract.room.property'])
                ->orderBy('due_date')
                ->get()
            : collect();

        $cur = $allInvoices->firstWhere('status', 'open');
        $curState = $cur ? $billing->invoiceState($cur, $today) : null;
        $lastPayment = $cur ? $cur->payments->sortByDesc('submitted_at')->first() : null;
        $openCount = $allInvoices->where('status', 'open')->count();

        $tickets = $tenant
            ? Ticket::whereHas('contract', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->where('status', '!=', 'done')
                ->with(['contract.room', 'updates'])
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $next = $contract ? $billing->nextIssue($contract) : null;

        return view('tenant.home', compact(
            'user', 'tenant', 'today', 'contract', 'property', 'room',
            'cur', 'curState', 'lastPayment', 'openCount', 'tickets', 'next',
            'billing', 'schedule',
        ));
    }

    public function history(Request $request, BillingService $billing): View
    {
        $tenant = $request->user()->tenant;
        $today = Clock::today();

        $invoices = $tenant
            ? Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->where('status', '!=', 'void')
                ->with(['items', 'payments', 'contract.room.property'])
                ->orderByDesc('due_date')
                ->get()
            : collect();

        $contract = $tenant?->activeContract()->with('room')->first()
            ?? $tenant?->contracts()->with('room')->latest('id')->first();
        $room = $contract?->room;

        $year = $today->format('Y');
        $paid = $invoices->where('status', 'paid');
        $paidThisYear = $paid
            ->filter(fn (Invoice $i) => $i->paid_at && $i->paid_at->format('Y') === $year)
            ->sum(fn (Invoice $i) => $billing->total($i, $i->contract->room->property, $today));
        $onTime = $paid->filter(fn (Invoice $i) => $billing->paidOnTime($i))->count();

        $byYear = $invoices->groupBy(fn (Invoice $i) => $i->due_date->format('Y'));

        return view('tenant.history', compact(
            'tenant', 'today', 'invoices', 'contract', 'room',
            'year', 'paid', 'paidThisYear', 'onTime', 'byYear', 'billing',
        ));
    }

    public function account(Request $request, ContractSchedule $schedule): View
    {
        $tenant = $request->user()->tenant;
        $today = Clock::today();
        $contract = $tenant?->activeContract()->with('room.property')->first();
        $room = $contract?->room;
        $property = $room?->property;
        $end = $contract ? $schedule->contractEnd($contract) : null;

        return view('tenant.account', compact('tenant', 'today', 'contract', 'room', 'property', 'end', 'schedule'));
    }

    public function requestEnd(Request $request, OccupancyService $occupancy): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $data = $request->validate([
            'planned_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $occupancy->requestEnd(
            $tenant,
            CarbonImmutable::parse($data['planned_date'], 'Asia/Jakarta'),
            $data['note'] ?? null,
        );

        return back()->with('success', 'Pengajuan terkirim ke pemilik');
    }

    public function cancelEnd(Request $request, OccupancyService $occupancy): RedirectResponse
    {
        $occupancy->cancelEndRequest($request->user()->tenant);

        return back()->with('success', 'Pengajuan dibatalkan');
    }
}
