<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Services\BillingService;
use App\Services\MeterService;
use App\Support\Clock;
use App\Support\Format;
use App\Support\OwnerContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request, BillingService $billing, MeterService $meter): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $properties = $owner->properties()->orderBy('id')->get();
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return view('owner.no-property');
        }

        $today = Clock::today();
        $roomId = $request->query('kamar') ? (int) $request->query('kamar') : null;
        $filterRoom = $roomId ? Room::where('property_id', $property->id)->find($roomId) : null;
        $filter = (string) $request->query('status', $filterRoom ? 'all' : 'open');

        $all = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', '!=', 'void')
            ->with(['items', 'payments', 'contract.room', 'contract.tenant'])
            ->orderByDesc('due_date')
            ->get()
            ->map(function (Invoice $inv) use ($billing, $property, $today) {
                return [
                    'invoice' => $inv,
                    'room' => $inv->contract->room,
                    'tenant' => $inv->contract->tenant,
                    'contract' => $inv->contract,
                    'state' => $billing->invoiceState($inv, $today),
                    'total' => $billing->total($inv, $property, $today),
                ];
            });

        $scoped = $filterRoom ? $all->filter(fn ($v) => $v['room']->id === $filterRoom->id)->values() : $all;

        $counts = [
            'open' => $scoped->filter(fn ($v) => in_array($v['state'], ['due', 'late'], true))->count(),
            'late' => $scoped->where('state', 'late')->count(),
            'pending' => $scoped->where('state', 'pending')->count(),
            'paid' => $scoped->where('state', 'paid')->count(),
            'all' => $scoped->count(),
        ];

        $shown = match ($filter) {
            'open' => $scoped->filter(fn ($v) => in_array($v['state'], ['due', 'late'], true))->sortBy(fn ($v) => $v['invoice']->due_date->toDateString())->values(),
            'late' => $scoped->where('state', 'late')->reverse()->values(),
            'pending' => $scoped->where('state', 'pending')->values(),
            'paid' => $scoped->where('state', 'paid')->values(),
            default => $scoped,
        };

        $groups = $shown->groupBy(fn ($v) => $v['invoice']->due_date->format('Y-m'))
            ->map(fn ($items, $key) => [
                'key' => $key,
                'label' => Format::month($key.'-01'),
                'items' => $items,
            ]);

        $pendingPayments = Payment::where('status', 'pending')
            ->whereHas('invoice.contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->with('invoice.contract.room')
            ->get();

        $meterProg = $property->electricity_metered ? $meter->meterProgress($property, $today) : null;
        $lateList = $scoped->where('state', 'late');
        $lateCount = $lateList->count();
        $lateTotal = $lateList->sum('total');

        return view('owner.bills.index', compact(
            'properties', 'property', 'today', 'filterRoom', 'filter',
            'counts', 'shown', 'groups', 'pendingPayments', 'meterProg',
            'lateCount', 'lateTotal', 'billing',
        ));
    }

    public function show(Invoice $invoice, BillingService $billing): View
    {
        Gate::authorize('manage', $invoice);
        $invoice->load(['items', 'payments' => fn ($q) => $q->orderByDesc('submitted_at'), 'contract.room.property', 'contract.tenant']);

        $today = Clock::today();
        $property = $invoice->contract->room->property;
        $pending = $invoice->payments->firstWhere('status', 'pending');
        $fee = $billing->lateFee($invoice, $property, $today);
        $cashTotal = $billing->subtotal($invoice) + $fee;

        return view('owner.bills.show', compact('invoice', 'property', 'today', 'pending', 'fee', 'cashTotal'));
    }

    public function receiptPdf(Invoice $invoice, BillingService $billing): Response
    {
        Gate::authorize('view', $invoice);
        abort_unless($invoice->status === 'paid', 404, 'Kuitansi PDF hanya tersedia untuk tagihan yang sudah lunas.');

        $invoice->load(['items', 'contract.room.property.owner.user', 'contract.tenant']);
        $property = $invoice->contract->room->property;
        $subtotal = $billing->subtotal($invoice);
        $fee = $billing->lateFee($invoice, $property, $invoice->paid_at ?? Clock::today());
        $total = $subtotal + $fee;

        $pdf = Pdf::loadView('pdf.receipt', [
            'invoice' => $invoice,
            'property' => $property,
            'room' => $invoice->contract->room,
            'tenant' => $invoice->contract->tenant,
            'contract' => $invoice->contract,
            'subtotal' => $subtotal,
            'lateFee' => $fee,
            'total' => $total,
            'title' => $billing->invoiceTitle($invoice, $invoice->contract->cycle_months),
        ]);

        $safeCode = str_replace(['/', '\\'], '-', $invoice->code);

        return $pdf->download("Kuitansi-{$safeCode}.pdf");
    }
}
