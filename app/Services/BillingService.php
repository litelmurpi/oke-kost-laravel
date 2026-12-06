<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Room;
use App\Support\Clock;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(
        private readonly ContractSchedule $schedule,
    ) {}

    public function subtotal(Invoice $inv): int
    {
        $items = $inv->relationLoaded('items') ? $inv->items : $inv->items()->get();

        return (int) $items->sum('amount');
    }

    /**
     * Hari terlambat terhitung denda (setelah masa tenggang), pada tanggal $asOf.
     */
    public function lateDays(Invoice $inv, Property $property, CarbonImmutable $asOf): int
    {
        $days = (int) $inv->due_date->startOfDay()->diffInDays($asOf->startOfDay(), false) - $property->late_fee_grace_days;

        return max(0, min($days, $property->late_fee_max_days));
    }

    /**
     * Denda keterlambatan. Dibekukan saat lunas; nol bila fitur dimatikan.
     */
    public function lateFee(Invoice $inv, Property $property, CarbonImmutable $asOf): int
    {
        if ($inv->status === 'paid') {
            return $inv->late_fee_waived ? 0 : (int) ($inv->late_fee_final ?? 0);
        }
        if ($inv->status === 'void' || ! $property->late_fee_enabled) {
            return 0;
        }

        return $this->lateDays($inv, $property, $asOf) * (int) $property->late_fee_per_day;
    }

    public function total(Invoice $inv, Property $property, CarbonImmutable $asOf): int
    {
        return $this->subtotal($inv) + $this->lateFee($inv, $property, $asOf);
    }

    public function invoiceState(Invoice $inv, CarbonImmutable $today): string
    {
        if ($inv->status === 'void') {
            return 'void';
        }
        if ($inv->status === 'paid') {
            return 'paid';
        }
        $payments = $inv->relationLoaded('payments') ? $inv->payments : $inv->payments()->get();
        if ($payments->contains(fn ($p) => $p->status === 'pending')) {
            return 'pending';
        }
        if ($today->startOfDay()->gt($inv->due_date->startOfDay())) {
            return 'late';
        }

        return 'due';
    }

    public function paidOnTime(Invoice $inv): bool
    {
        return $inv->status === 'paid' && $inv->paid_at !== null && $inv->paid_at->startOfDay()->lte($inv->due_date->startOfDay());
    }

    public function invoiceTitle(Invoice $inv, int $cycle = 1): string
    {
        if ($inv->period_index === 0) {
            return 'Tagihan masuk · '.Format::month($inv->period_start);
        }
        if ($cycle > 1) {
            return 'Sewa '.Format::monthShort($inv->period_start).' – '.Format::monthShort($inv->period_end);
        }

        return 'Tagihan '.Format::month($inv->period_start);
    }

    public function invoicePeriodLabel(Invoice $inv, int $cycle = 1): string
    {
        if ($inv->period_index === 0) {
            return 'Masuk · '.Format::monthShort($inv->period_start);
        }
        if ($cycle > 1) {
            $startMonth = explode(' ', Format::monthShort($inv->period_start))[0];

            return $startMonth.' – '.Format::monthShort($inv->period_end);
        }

        return Format::month($inv->period_start);
    }

    /**
     * @return array<int, array{kind: string, label: string, hint: ?string, amount: int}>
     */
    public function buildLines(Contract $contract, Room $room, Property $property, int $index): array
    {
        $m = $contract->cycle_months;
        $times = fn (int $n): ?string => $m > 1 ? "{$m} bulan × Rp".Format::number($n) : null;

        $lines = [[
            'kind' => 'rent',
            'label' => 'Sewa kamar',
            'hint' => $times((int) $contract->rent),
            'amount' => (int) $contract->rent * $m,
        ]];

        $fees = $property->fees()->get()->concat($room->extraFees()->get());
        foreach ($fees as $f) {
            $lines[] = [
                'kind' => 'fee',
                'label' => $f->name,
                'hint' => $times((int) $f->amount),
                'amount' => (int) $f->amount * $m,
            ];
        }

        if ($index === 0 && (int) $contract->deposit > 0) {
            $lines[] = [
                'kind' => 'deposit',
                'label' => 'Deposit',
                'hint' => 'Dikembalikan saat check-out',
                'amount' => (int) $contract->deposit,
            ];
        }

        return $lines;
    }

    /**
     * @return array{kind: string, label: string, hint: string, amount: int, reading_id: int}
     */
    public function electricityLine(MeterReading $r): array
    {
        $kwh = $r->current_reading - $r->previous_reading;
        $monthName = Format::monthName($r->period.'-01');

        return [
            'kind' => 'electricity',
            'label' => "Listrik {$monthName}",
            'hint' => Format::number($kwh).' kWh × Rp'.Format::number($r->rate_per_kwh),
            'amount' => (int) round($kwh * $r->rate_per_kwh),
            'reading_id' => $r->id,
        ];
    }

    private function generateInvoiceCode(Property $property, Room $room, CarbonImmutable $due): string
    {
        $yymm = $due->format('ym');
        $base = "INV/{$property->code}/{$yymm}/{$room->room_number}";
        $code = $base;
        $n = 2;
        while (Invoice::where('code', $code)->exists()) {
            $code = "{$base}-{$n}";
            $n++;
        }

        return $code;
    }

    public function createInvoice(Contract $contract, int $index): Invoice
    {
        return DB::transaction(function () use ($contract, $index) {
            $room = $contract->room()->with(['property', 'extraFees'])->firstOrFail();
            $property = $room->property;
            $due = $this->schedule->periodStart($contract->start_date, $index, $contract->cycle_months);
            $end = $this->schedule->periodEnd($contract->start_date, $index, $contract->cycle_months);
            $contractLast = $this->schedule->contractEnd($contract);
            $periodEnd = $end->gt($contractLast) ? $contractLast : $end;

            $issueDate = $this->schedule->issueDateFor(
                $due,
                $property->reminder_days,
                $contract->created_at->startOfDay(),
            );

            $invoice = Invoice::create([
                'code' => $this->generateInvoiceCode($property, $room, $due),
                'contract_id' => $contract->id,
                'period_index' => $index,
                'period_start' => $due->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'issue_date' => $issueDate->toDateString(),
                'due_date' => $due->toDateString(),
                'status' => 'open',
                'late_fee_final' => 0,
                'late_fee_waived' => false,
            ]);

            foreach ($this->buildLines($contract, $room, $property, $index) as $line) {
                $invoice->items()->create($line);
            }

            // Listrik yang belum ditagihkan ikut masuk tagihan berikutnya.
            $unbilled = MeterReading::where('contract_id', $contract->id)
                ->whereNull('invoice_id')
                ->orderBy('period')
                ->lockForUpdate()
                ->get();

            foreach ($unbilled as $reading) {
                $invoice->items()->create($this->electricityLine($reading));
                $reading->update(['invoice_id' => $invoice->id]);
            }

            return $invoice->load('items', 'payments');
        });
    }

    /**
     * Mesin tagihan berulang: terbitkan semua tagihan yang tanggal terbitnya
     * sudah lewat (H-reminderDays) untuk kontrak aktif. Idempoten.
     *
     * @return Collection<int, Invoice>
     */
    public function runBilling(?CarbonImmutable $today = null, ?int $ownerId = null): Collection
    {
        $today = ($today ?? Clock::today())->startOfDay();
        $created = collect();

        $query = Contract::where('status', 'active')
            ->with(['room.property', 'invoices']);

        if ($ownerId !== null) {
            $query->whereHas('room.property', fn ($q) => $q->where('owner_id', $ownerId));
        }

        $contracts = $query->get();

        foreach ($contracts as $contract) {
            $property = $contract->room?->property;
            if (! $property) {
                continue;
            }
            $n = $this->schedule->periodCount($contract);
            $existingIndexes = $contract->invoices->pluck('period_index')->flip();

            for ($i = 0; $i < $n; $i++) {
                $due = $this->schedule->periodStart($contract->start_date, $i, $contract->cycle_months);
                $issue = $this->schedule->issueDateFor($due, $property->reminder_days, $contract->created_at->startOfDay());
                if ($issue->gt($today)) {
                    break;
                }
                if ($existingIndexes->has($i)) {
                    continue;
                }

                // Double-check inside transaction in case of concurrent requests
                $inv = DB::transaction(function () use ($contract, $i) {
                    if (Invoice::where('contract_id', $contract->id)->where('period_index', $i)->lockForUpdate()->exists()) {
                        return null;
                    }

                    return $this->createInvoice($contract, $i);
                });

                if ($inv) {
                    $created->push($inv);
                }
            }
        }

        return $created;
    }

    public function attachableInvoice(Contract $contract): ?Invoice
    {
        return Invoice::where('contract_id', $contract->id)
            ->where('status', 'open')
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', '!=', 'rejected'))
            ->orderBy('due_date')
            ->first();
    }

    /**
     * @return array{index: int, due_date: CarbonImmutable, issue_date: CarbonImmutable}|null
     */
    public function nextIssue(Contract $contract): ?array
    {
        if ($contract->status !== 'active') {
            return null;
        }
        $property = $contract->room->property;
        $n = $this->schedule->periodCount($contract);
        $existing = $contract->invoices()->pluck('period_index')->flip();

        for ($i = 0; $i < $n; $i++) {
            if ($existing->has($i)) {
                continue;
            }
            $due = $this->schedule->periodStart($contract->start_date, $i, $contract->cycle_months);
            $issue = $this->schedule->issueDateFor($due, $property->reminder_days, $contract->created_at->startOfDay());

            return [
                'index' => $i,
                'due_date' => $due,
                'issue_date' => $issue,
            ];
        }

        return null;
    }
}
