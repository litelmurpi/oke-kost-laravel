<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Support\Clock;
use App\Support\MediaStorage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function show(Invoice $invoice, BillingService $billing): View
    {
        Gate::authorize('view', $invoice);
        $invoice->load(['items', 'payments' => fn ($q) => $q->orderByDesc('submitted_at'), 'contract.room.property', 'contract.tenant']);

        $today = Clock::today();
        $property = $invoice->contract->room->property;
        $state = $billing->invoiceState($invoice, $today);
        $last = $invoice->payments->first();
        $canPay = $invoice->status === 'open' && $state !== 'pending';

        return view('tenant.invoices.show', compact('invoice', 'property', 'today', 'state', 'last', 'canPay'));
    }

    public function create(Invoice $invoice, BillingService $billing): View|RedirectResponse
    {
        Gate::authorize('view', $invoice);
        $invoice->load(['items', 'payments', 'contract.room.property']);
        $today = Clock::today();

        if ($invoice->status !== 'open' || $invoice->payments->contains('status', 'pending')) {
            return redirect()->route('tenant.invoices.show', $invoice);
        }

        $property = $invoice->contract->room->property;
        $total = $billing->total($invoice, $property, $today);

        return view('tenant.invoices.pay', compact('invoice', 'property', 'today', 'total', 'billing'));
    }

    public function store(Request $request, Invoice $invoice, PaymentService $service): RedirectResponse
    {
        Gate::authorize('view', $invoice);
        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'amount' => ['required', 'integer', 'min:1000', 'max:500000000'],
            'transfer_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:140'],
        ], [
            'proof.required' => 'Pilih foto atau PDF bukti transfer dulu.',
            'proof.mimes' => 'Bukti transfer harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran file bukti maksimal 2 MB.',
            'amount.required' => 'Isi nominal yang ditransfer.',
            'transfer_date.required' => 'Pilih tanggal transfer.',
        ]);

        $path = MediaStorage::storePrivate($request->file('proof'), 'proofs');
        $service->submitPayment(
            $invoice,
            (int) $data['amount'],
            CarbonImmutable::parse($data['transfer_date'], 'Asia/Jakarta'),
            $data['note'] ?? null,
            $path,
        );

        return redirect()->route('tenant.invoices.show', $invoice)
            ->with('success', 'Bukti bayar terkirim · menunggu verifikasi pemilik');
    }
}
