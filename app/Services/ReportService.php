<?php

namespace App\Services;

use App\Models\Checkout;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private readonly ContractSchedule $schedule,
        private readonly BillingService $billing,
    ) {}

    /**
     * @return array{total: int, occupied: int, vacant: int, maintenance: int, rate: float}
     */
    public function occupancy(Property $property): array
    {
        $rooms = $property->rooms()->get();
        $c = ['total' => $rooms->count(), 'occupied' => 0, 'vacant' => 0, 'maintenance' => 0];
        foreach ($rooms as $r) {
            if (isset($c[$r->status])) {
                $c[$r->status]++;
            }
        }
        $c['rate'] = $c['total'] > 0 ? $c['occupied'] / $c['total'] : 0.0;

        return $c;
    }

    /**
     * Pendapatan & tagihan bulan YYYY-MM.
     * Catatan: baris 'deposit' tidak dihitung ke pendapatan sewa (dipisah).
     *
     * @return array<string, mixed>
     */
    public function monthIncome(Property $property, string $month, CarbonImmutable $today): array
    {
        $invoices = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', '!=', 'void')
            ->where('due_date', 'like', "{$month}-%")
            ->with(['items', 'payments'])
            ->get();

        $billed = 0;
        $collected = 0;
        $depositCollected = 0;
        $counts = ['paid' => 0, 'pending' => 0, 'late' => 0, 'due' => 0];

        foreach ($invoices as $inv) {
            $state = $this->billing->invoiceState($inv, $today);
            if (isset($counts[$state])) {
                $counts[$state]++;
            }

            $operatingSubtotal = (int) $inv->items->where('kind', '!=', 'deposit')->sum('amount');
            $depositAmount = (int) $inv->items->where('kind', 'deposit')->sum('amount');
            $fee = $this->billing->lateFee($inv, $property, $today);
            $invOperatingTotal = $operatingSubtotal + $fee;

            $billed += $invOperatingTotal;
            if ($state === 'paid') {
                $collected += $invOperatingTotal;
                $depositCollected += $depositAmount;
            }
        }

        return [
            'month' => $month,
            'billed' => $billed,
            'collected' => $collected,
            'depositCollected' => $depositCollected,
            'outstanding' => $billed - $collected,
            'counts' => $counts,
            'total' => $invoices->count(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function incomeSeries(Property $property, CarbonImmutable $today, int $months = 6): array
    {
        $base = CarbonImmutable::parse($today->format('Y-m-01'), 'Asia/Jakarta');
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = $base->subMonthsNoOverflow($i)->format('Y-m');
            $out[] = $this->monthIncome($property, $m, $today);
        }

        return $out;
    }

    public function onTimeRate(Property $property, CarbonImmutable $today): ?float
    {
        $due = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', '!=', 'void')
            ->where('period_index', '>', 0)
            ->whereDate('due_date', '<=', $today->toDateString())
            ->get();

        if ($due->isEmpty()) {
            return null;
        }

        $onTime = $due->filter(fn (Invoice $inv) => $this->billing->paidOnTime($inv))->count();

        return $onTime / $due->count();
    }

    /**
     * @return Collection<int, Invoice>
     */
    public function upcomingDue(Property $property, CarbonImmutable $today, int $days = 14): Collection
    {
        $limit = $today->addDays($days)->toDateString();

        return Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', 'open')
            ->whereDate('due_date', '>=', $today->toDateString())
            ->whereDate('due_date', '<=', $limit)
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'pending'))
            ->with(['items', 'payments', 'contract.room', 'contract.tenant'])
            ->orderBy('due_date')
            ->get();
    }

    /**
     * @return Collection<int, array{contract: Contract, end: CarbonImmutable}>
     */
    public function endingContracts(Property $property, CarbonImmutable $today, int $days = 30): Collection
    {
        $limit = $today->addDays($days);

        return Contract::whereHas('room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', 'active')
            ->with(['room', 'tenant'])
            ->get()
            ->map(fn (Contract $c) => ['contract' => $c, 'end' => $this->schedule->contractEnd($c)])
            ->filter(fn (array $x) => $x['end']->lte($limit))
            ->sortBy(fn (array $x) => $x['end']->toDateString())
            ->values();
    }

    /**
     * @return array{pending: Collection<int, Payment>, late: Collection<int, Invoice>, newTickets: Collection<int, Ticket>, endRequests: Collection<int, Contract>}
     */
    public function ownerTodo(Property $property, CarbonImmutable $today): array
    {
        $pending = Payment::where('status', 'pending')
            ->whereHas('invoice.contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->with(['invoice.contract.room', 'invoice.contract.tenant'])
            ->orderBy('submitted_at')
            ->get();

        $late = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', 'open')
            ->whereDate('due_date', '<', $today->toDateString())
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'pending'))
            ->with(['items', 'payments', 'contract.room', 'contract.tenant'])
            ->orderBy('due_date')
            ->get();

        $newTickets = Ticket::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', 'new')
            ->with(['contract.room', 'contract.tenant'])
            ->orderByDesc('created_at')
            ->get();

        $endRequests = Contract::whereHas('room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', 'active')
            ->whereNotNull('end_requested_at')
            ->with(['room', 'tenant'])
            ->get();

        return [
            'pending' => $pending,
            'late' => $late,
            'newTickets' => $newTickets,
            'endRequests' => $endRequests,
        ];
    }

    /**
     * Buku Kas Pendapatan & Deposit (query langsung dari invoice lunas & checkout, tanpa entri ulang).
     *
     * @return array<string, mixed>
     */
    public function cashBook(Property $property, string $month): array
    {
        $paidInvoices = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('status', 'paid')
            ->where('paid_at', 'like', "{$month}-%")
            ->with(['items', 'contract.room', 'contract.tenant'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $entries = collect();
        $totalRent = 0;
        $totalFees = 0;
        $totalElectricity = 0;
        $totalLateFee = 0;
        $totalDepositIn = 0;

        foreach ($paidInvoices as $inv) {
            $rent = (int) $inv->items->where('kind', 'rent')->sum('amount');
            $fees = (int) $inv->items->where('kind', 'fee')->sum('amount');
            $elec = (int) $inv->items->where('kind', 'electricity')->sum('amount');
            $late = $inv->late_fee_waived ? 0 : (int) ($inv->late_fee_final ?? 0);
            $deposit = (int) $inv->items->where('kind', 'deposit')->sum('amount');
            $operating = $rent + $fees + $elec + $late;

            $totalRent += $rent;
            $totalFees += $fees;
            $totalElectricity += $elec;
            $totalLateFee += $late;
            $totalDepositIn += $deposit;

            $entries->push([
                'date' => $inv->paid_at,
                'type' => 'income',
                'invoice' => $inv,
                'room' => $inv->contract->room,
                'tenant' => $inv->contract->tenant,
                'operating_amount' => $operating,
                'deposit_amount' => $deposit,
                'via' => $inv->paid_via,
            ]);
        }

        $checkouts = Checkout::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))
            ->where('checkout_date', 'like', "{$month}-%")
            ->with(['deductions', 'contract.room', 'contract.tenant'])
            ->orderByDesc('checkout_date')
            ->get();

        $totalDepositRefund = (int) $checkouts->sum('refund');

        return [
            'month' => $month,
            'entries' => $entries,
            'checkouts' => $checkouts,
            'totalRent' => $totalRent,
            'totalFees' => $totalFees,
            'totalElectricity' => $totalElectricity,
            'totalLateFee' => $totalLateFee,
            'totalIncome' => $totalRent + $totalFees + $totalElectricity + $totalLateFee,
            'totalDepositIn' => $totalDepositIn,
            'totalDepositRefund' => $totalDepositRefund,
        ];
    }

    /**
     * Penanda terpenting per kamar untuk papan kamar.
     *
     * @return array{flag: ?string, lateDays?: int}
     */
    public function roomFlag(Room $room, CarbonImmutable $today): array
    {
        $contract = $room->activeContract;
        if (! $contract) {
            return ['flag' => null];
        }

        $open = $contract->invoices()->where('status', 'open')->with('payments')->orderBy('due_date')->get();
        $late = $open->first(fn (Invoice $i) => $this->billing->invoiceState($i, $today) === 'late');
        if ($late) {
            return ['flag' => 'late', 'lateDays' => $this->schedule->daysBetween($late->due_date, $today)];
        }
        if ($open->contains(fn (Invoice $i) => $this->billing->invoiceState($i, $today) === 'pending')) {
            return ['flag' => 'pending'];
        }
        if ($contract->end_requested_at !== null) {
            return ['flag' => 'endRequest'];
        }
        $phase = $this->schedule->contractPhase($contract, $today);
        if ($phase === 'ending' || $phase === 'expired') {
            return ['flag' => 'ending'];
        }

        return ['flag' => null];
    }
}
