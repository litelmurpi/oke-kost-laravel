<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Support\Clock;
use App\Support\Format;
use App\Support\OwnerContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VerifyController extends Controller
{
    public const REASONS = [
        'Nominal tidak sesuai',
        'Foto tidak jelas',
        'Rekening tujuan salah',
        'Transfer belum masuk ke rekening',
    ];

    public function index(Request $request, BillingService $billing): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return redirect()->route('owner.home');
        }

        $today = Clock::today();
        $queue = Payment::where('status', 'pending')
            ->whereHas('invoice.contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->with(['invoice.items', 'invoice.contract.room', 'invoice.contract.tenant'])
            ->orderBy('submitted_at')
            ->get();

        $requested = (int) $request->query('bayar', 0);
        $idx = $requested ? max(0, (int) $queue->search(fn (Payment $p) => $p->id === $requested)) : 0;
        $payment = $queue->get($idx);

        return view('owner.verify', [
            'property' => $property,
            'today' => $today,
            'queue' => $queue,
            'idx' => $idx,
            'payment' => $payment,
            'reasons' => self::REASONS,
            'billing' => $billing,
        ]);
    }

    public function approve(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        Gate::authorize('review', $payment);
        $waive = $request->boolean('waive_late_fee');
        $payment->load('invoice.contract.room', 'invoice.contract.tenant');

        $approved = $service->approvePayment($payment, $request->user(), $waive);
        $roomNo = $payment->invoice->contract->room->room_number;
        $firstName = explode(' ', $payment->invoice->contract->tenant->name)[0];

        return redirect()->route('owner.verify.index')
            ->with('success', "Kamar {$roomNo} lunas")
            ->with('toast_description', Format::rupiah($approved->amount)." dari {$firstName}")
            ->with('undo', [
                'url' => route('owner.verify.undo', $approved),
                'label' => 'Batalkan',
            ]);
    }

    public function reject(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        Gate::authorize('review', $payment);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:150'],
            'detail' => ['nullable', 'string', 'max:100'],
        ]);

        $text = trim($data['reason']).(! empty(trim((string) ($data['detail'] ?? ''))) ? '. '.trim((string) $data['detail']) : '');
        $payment->load('invoice.contract.room');
        $roomNo = $payment->invoice->contract->room->room_number;

        $service->rejectPayment($payment, $text, $request->user());

        return redirect()->route('owner.verify.index')
            ->with('success', "Bukti kamar {$roomNo} ditolak, penghuni diminta kirim ulang");
    }

    public function undo(Payment $payment, PaymentService $service): RedirectResponse
    {
        Gate::authorize('review', $payment);
        $service->undoApproval($payment, enforceWindow: true);

        return redirect()->route('owner.verify.index', ['bayar' => $payment->id])
            ->with('info', 'Verifikasi dibatalkan, bukti kembali ke antrean');
    }

    public function recordCash(Request $request, Invoice $invoice, PaymentService $service): RedirectResponse
    {
        Gate::authorize('manage', $invoice);
        $data = $request->validate([
            'paid_date' => ['required', 'date'],
            'waive_late_fee' => ['nullable', 'boolean'],
        ]);

        $date = CarbonImmutable::parse($data['paid_date'], 'Asia/Jakarta');
        $p = $service->recordCashPayment($invoice, $date, $request->user(), $request->boolean('waive_late_fee'));

        $invoice->load('contract.room');

        return redirect()->route('owner.bills.show', $invoice)
            ->with('success', "Kamar {$invoice->contract->room->room_number} lunas")
            ->with('toast_description', Format::rupiah($p->amount).' diterima tunai');
    }
}
