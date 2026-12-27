<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Clock;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly BillingService $billing,
    ) {}

    /**
     * @param  array<string, mixed>|null  $proofMeta
     */
    public function submitPayment(
        Invoice $invoice,
        int $amount,
        CarbonImmutable $transferDate,
        ?string $note = null,
        ?string $proofPath = null,
        ?array $proofMeta = null,
        ?CarbonImmutable $now = null,
    ): Payment {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($invoice, $amount, $transferDate, $note, $proofPath, $proofMeta, $now) {
            $inv = Invoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();
            if ($inv->status !== 'open') {
                throw new DomainException('Tagihan ini sudah lunas.');
            }
            if (Payment::where('invoice_id', $inv->id)->where('status', 'pending')->exists()) {
                throw new DomainException('Bukti untuk tagihan ini sedang dicek pemilik.');
            }
            if ($transferDate->startOfDay()->gt($now->startOfDay())) {
                throw new DomainException('Tanggal transfer tidak boleh di masa depan.');
            }

            return Payment::create([
                'invoice_id' => $inv->id,
                'amount' => max(1, (int) round($amount)),
                'transfer_date' => $transferDate->toDateString(),
                'method' => 'transfer',
                'proof_path' => $proofPath,
                'proof_meta' => $proofMeta,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'status' => 'pending',
                'submitted_at' => $now->toDateTimeString(),
            ]);
        });
    }

    private function markPaid(Invoice $inv, CarbonImmutable $paidAt, string $via, bool $waive): void
    {
        $property = $inv->contract->room->property;
        $fee = $this->billing->lateFee($inv, $property, $paidAt);
        $inv->update([
            'late_fee_final' => $fee,
            'late_fee_waived' => $waive && $fee > 0,
            'status' => 'paid',
            'paid_at' => $paidAt->toDateString(),
            'paid_via' => $via,
        ]);
    }

    public function approvePayment(
        Payment $payment,
        ?User $reviewer = null,
        bool $waiveLateFee = false,
        ?CarbonImmutable $now = null,
    ): Payment {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($payment, $reviewer, $waiveLateFee, $now) {
            $p = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') {
                throw new DomainException('Bukti ini sudah diperiksa.');
            }
            $inv = Invoice::where('id', $p->invoice_id)->with('contract.room.property')->lockForUpdate()->firstOrFail();
            if ($inv->status !== 'open') {
                throw new DomainException('Tagihan ini sudah lunas atau dibatalkan.');
            }

            $property = $inv->contract->room->property;
            $expected = $this->billing->subtotal($inv)
                + ($waiveLateFee ? 0 : $this->billing->lateFee($inv, $property, $p->transfer_date));

            if ($p->amount < $expected) {
                throw new DomainException('Nominal transfer masih kurang '.Format::rupiah($expected - $p->amount).'. Periksa kembali bukti bayar.');
            }

            $p->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer?->id,
                'reviewed_at' => $now->toDateTimeString(),
            ]);

            $this->markPaid($inv, $p->transfer_date, 'transfer', $waiveLateFee);

            return $p->fresh('invoice');
        });
    }

    public function rejectPayment(
        Payment $payment,
        string $reason,
        ?User $reviewer = null,
        ?CarbonImmutable $now = null,
    ): Payment {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($payment, $reason, $reviewer, $now) {
            $p = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') {
                throw new DomainException('Bukti ini sudah diperiksa.');
            }
            if (trim($reason) === '') {
                throw new DomainException('Tuliskan alasan agar penghuni tahu apa yang harus diperbaiki.');
            }

            $p->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewer?->id,
                'reviewed_at' => $now->toDateTimeString(),
                'reject_reason' => trim($reason),
            ]);

            return $p->fresh();
        });
    }

    public function undoApproval(Payment $payment, bool $enforceWindow = true, ?CarbonImmutable $now = null): Payment
    {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($payment, $enforceWindow, $now) {
            $p = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'approved') {
                throw new DomainException('Hanya persetujuan yang masih aktif yang dapat dibatalkan.');
            }
            if ($enforceWindow && $p->reviewed_at) {
                $elapsed = (int) $p->reviewed_at->diffInSeconds($now, false);
                if ($elapsed > config('okekost.undo_window_seconds', 60)) {
                    throw new DomainException('Batas waktu pembatalan (60 detik) sudah lewat.');
                }
            }

            $inv = Invoice::where('id', $p->invoice_id)->lockForUpdate()->firstOrFail();

            $p->update([
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            $inv->update([
                'status' => 'open',
                'paid_at' => null,
                'paid_via' => null,
                'late_fee_final' => 0,
                'late_fee_waived' => false,
            ]);

            return $p->fresh('invoice');
        });
    }

    public function recordCashPayment(
        Invoice $invoice,
        CarbonImmutable $date,
        ?User $reviewer = null,
        bool $waiveLateFee = false,
        ?CarbonImmutable $now = null,
    ): Payment {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($invoice, $date, $reviewer, $waiveLateFee, $now) {
            $inv = Invoice::where('id', $invoice->id)->with(['contract.room.property', 'items'])->lockForUpdate()->firstOrFail();
            if ($inv->status !== 'open') {
                throw new DomainException('Tagihan ini sudah lunas.');
            }
            if ($date->startOfDay()->gt($now->startOfDay())) {
                throw new DomainException('Tanggal bayar tidak boleh di masa depan.');
            }

            Payment::where('invoice_id', $inv->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'reviewed_by' => $reviewer?->id,
                    'reviewed_at' => $now->toDateTimeString(),
                    'reject_reason' => 'Dibayar tunai langsung ke pemilik.',
                ]);

            $property = $inv->contract->room->property;
            $amount = $this->billing->subtotal($inv) + ($waiveLateFee ? 0 : $this->billing->lateFee($inv, $property, $date));

            $p = Payment::create([
                'invoice_id' => $inv->id,
                'reviewed_by' => $reviewer?->id,
                'amount' => $amount,
                'transfer_date' => $date->toDateString(),
                'method' => 'cash',
                'status' => 'approved',
                'submitted_at' => $now->toDateTimeString(),
                'reviewed_at' => $now->toDateTimeString(),
            ]);

            $this->markPaid($inv, $date, 'cash', $waiveLateFee);

            return $p;
        });
    }
}
