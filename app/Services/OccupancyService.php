<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Checkout;
use App\Models\Contract;
use App\Models\ContractExtension;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Support\Clock;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OccupancyService
{
    public function __construct(
        private readonly ContractSchedule $schedule,
        private readonly BillingService $billing,
    ) {}

    /**
     * @param  array{name: string, phone: string, email?: ?string, id_number?: ?string, id_photo_path?: ?string, emergency_contact?: ?string}  $tenantData
     * @param  array{start_date: string, cycle_months: int, term_months: int, rent: int, deposit: int}  $contractData
     * @return array{tenant: Tenant, contract: Contract, invoice: Invoice}
     */
    public function checkIn(Room $room, array $tenantData, array $contractData, ?CarbonImmutable $today = null): array
    {
        $today = $today ?? Clock::today();

        return DB::transaction(function () use ($room, $tenantData, $contractData, $today) {
            $room = Room::where('id', $room->id)->with('property')->lockForUpdate()->firstOrFail();
            $property = $room->property;

            if ($room->status === 'occupied' || $room->activeContract()->exists()) {
                throw new DomainException("Kamar {$room->room_number} sudah terisi.");
            }

            $cycle = (int) $contractData['cycle_months'];
            $term = (int) $contractData['term_months'];
            if (! in_array($cycle, [1, 3, 6], true)) {
                throw new DomainException('Siklus bayar harus 1, 3, atau 6 bulan.');
            }
            if ($term <= 0 || $term % $cycle !== 0) {
                throw new DomainException('Lama sewa harus kelipatan siklus bayar.');
            }

            do {
                $code = Format::generateActivationCode();
            } while (Tenant::where('activation_code', $code)->exists());

            $tenant = Tenant::create([
                'owner_id' => $property->owner_id,
                'name' => trim($tenantData['name']),
                'phone' => trim($tenantData['phone']),
                'email' => ! empty($tenantData['email']) ? trim(strtolower($tenantData['email'])) : null,
                'id_number' => ! empty($tenantData['id_number']) ? trim($tenantData['id_number']) : null,
                'id_photo_path' => $tenantData['id_photo_path'] ?? null,
                'emergency_contact' => ! empty($tenantData['emergency_contact']) ? trim($tenantData['emergency_contact']) : null,
                'activation_code' => $code,
            ]);

            $deposit = $property->deposit_enabled ? max(0, (int) $contractData['deposit']) : 0;

            $contract = Contract::create([
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'start_date' => $contractData['start_date'],
                'term_months' => $term,
                'cycle_months' => (string) $cycle,
                'rent' => (int) $contractData['rent'],
                'deposit' => $deposit,
                'status' => 'active',
                'created_at' => Clock::now()->toDateTimeString(),
            ]);

            $room->update([
                'status' => 'occupied',
                'maintenance_note' => null,
                'maintenance_since' => null,
            ]);

            $invoice = $this->billing->createInvoice($contract, 0);
            $this->billing->runBilling($today, $property->owner_id);

            return [
                'tenant' => $tenant,
                'contract' => $contract,
                'invoice' => $invoice,
            ];
        });
    }

    public function extendContract(Contract $contract, int $months, ?CarbonImmutable $today = null): Contract
    {
        $today = $today ?? Clock::today();

        return DB::transaction(function () use ($contract, $months, $today) {
            $contract = Contract::where('id', $contract->id)->with('room.property')->lockForUpdate()->firstOrFail();
            if ($contract->status !== 'active') {
                throw new DomainException('Kontrak sudah selesai.');
            }
            if ($months <= 0 || $months % $contract->cycle_months !== 0) {
                throw new DomainException('Perpanjangan harus kelipatan siklus bayar.');
            }

            $contract->update([
                'term_months' => $contract->term_months + $months,
                'end_requested_at' => null,
                'planned_end_date' => null,
                'end_note' => null,
                'end_request_seen' => false,
            ]);

            ContractExtension::create([
                'contract_id' => $contract->id,
                'extended_at' => $today->toDateString(),
                'months' => $months,
            ]);

            $this->billing->runBilling($today, $contract->room->property->owner_id);

            return $contract->fresh('extensions');
        });
    }

    public function requestEnd(Tenant $tenant, CarbonImmutable $plannedDate, ?string $note = null, ?CarbonImmutable $now = null): Contract
    {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($tenant, $plannedDate, $note, $now) {
            $contract = Contract::where('tenant_id', $tenant->id)->where('status', 'active')->lockForUpdate()->first();
            if (! $contract) {
                throw new DomainException('Kamu tidak punya sewa aktif.');
            }
            if ($plannedDate->startOfDay()->lt($now->startOfDay())) {
                throw new DomainException('Tanggal keluar tidak boleh di masa lalu.');
            }

            $contract->update([
                'end_requested_at' => $now->toDateTimeString(),
                'planned_end_date' => $plannedDate->toDateString(),
                'end_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'end_request_seen' => false,
            ]);

            return $contract->fresh();
        });
    }

    public function cancelEndRequest(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant) {
            $contract = Contract::where('tenant_id', $tenant->id)->where('status', 'active')->lockForUpdate()->first();
            if (! $contract) {
                throw new DomainException('Kamu tidak punya sewa aktif.');
            }
            $contract->update([
                'end_requested_at' => null,
                'planned_end_date' => null,
                'end_note' => null,
                'end_request_seen' => false,
            ]);
        });
    }

    /**
     * @return Collection<int, Invoice>
     */
    public function outstandingAt(Contract $contract, CarbonImmutable $date): Collection
    {
        return Invoice::where('contract_id', $contract->id)
            ->where('status', 'open')
            ->whereDate('due_date', '<=', $date->toDateString())
            ->with(['items', 'payments'])
            ->orderBy('due_date')
            ->get();
    }

    /**
     * @param  array<int, array{label: string, amount: int}>  $deductions
     * @return array{contract: Contract, outstanding: Collection<int, Invoice>, outstandingTotal: int, deductionTotal: int, refund: int, blocked: bool}
     */
    public function checkoutPreview(
        Contract $contract,
        CarbonImmutable $date,
        array $deductions = [],
        bool $settleFromDeposit = false,
        ?CarbonImmutable $today = null,
    ): array {
        $today = $today ?? Clock::today();
        $property = $contract->room->property;
        $outstanding = $this->outstandingAt($contract, $date);
        $outstandingTotal = $outstanding->sum(fn (Invoice $inv) => $this->billing->total($inv, $property, $today));
        $deductionTotal = collect($deductions)->sum(fn (array $d) => (int) $d['amount']);
        $settled = $settleFromDeposit ? $outstandingTotal : 0;
        $refund = (int) $contract->deposit - $deductionTotal - $settled;

        return [
            'contract' => $contract,
            'outstanding' => $outstanding,
            'outstandingTotal' => $outstandingTotal,
            'deductionTotal' => $deductionTotal,
            'refund' => $refund,
            'blocked' => ! $settleFromDeposit && $outstanding->isNotEmpty(),
        ];
    }

    /**
     * @param  array<int, array{label: string, amount: int}>  $deductions
     */
    public function checkout(
        Contract $contract,
        CarbonImmutable $date,
        array $deductions = [],
        bool $settleFromDeposit = false,
        ?string $note = null,
        ?CarbonImmutable $today = null,
    ): Contract {
        $today = $today ?? Clock::today();

        return DB::transaction(function () use ($contract, $date, $deductions, $settleFromDeposit, $note, $today) {
            $contract = Contract::where('id', $contract->id)->with('room.property')->lockForUpdate()->firstOrFail();
            if ($contract->status !== 'active') {
                throw new DomainException('Kontrak sudah selesai.');
            }
            if ($date->startOfDay()->lt($contract->start_date->startOfDay())) {
                throw new DomainException('Tanggal check-out sebelum tanggal masuk.');
            }

            $pv = $this->checkoutPreview($contract, $date, $deductions, $settleFromDeposit, $today);
            if ($pv['blocked']) {
                throw new DomainException('Masih ada tagihan yang belum lunas.');
            }
            if ($pv['refund'] < 0) {
                throw new DomainException('Deposit tidak cukup untuk menutup potongan dan tunggakan.');
            }

            $property = $contract->room->property;

            if ($settleFromDeposit) {
                foreach ($pv['outstanding'] as $inv) {
                    $inv = Invoice::where('id', $inv->id)->lockForUpdate()->firstOrFail();
                    $fee = $this->billing->lateFee($inv, $property, $today);
                    $inv->update([
                        'late_fee_final' => $fee,
                        'status' => 'paid',
                        'paid_at' => $date->toDateString(),
                        'paid_via' => 'deposit',
                    ]);
                }
            }

            // Tagihan setelah tanggal keluar dibatalkan, bukti pending ikut ditolak.
            $futureOpenIds = Invoice::where('contract_id', $contract->id)
                ->where('status', 'open')
                ->whereDate('due_date', '>', $date->toDateString())
                ->pluck('id');

            if ($futureOpenIds->isNotEmpty()) {
                Invoice::whereIn('id', $futureOpenIds)->update(['status' => 'void']);
                Payment::whereIn('invoice_id', $futureOpenIds)
                    ->where('status', 'pending')
                    ->update(['status' => 'rejected', 'reject_reason' => 'Kontrak selesai sebelum jatuh tempo.']);
            }

            $checkout = Checkout::create([
                'contract_id' => $contract->id,
                'checkout_date' => $date->toDateString(),
                'refund' => $pv['refund'],
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            ]);

            foreach ($deductions as $d) {
                $label = trim((string) ($d['label'] ?? ''));
                $amount = (int) ($d['amount'] ?? 0);
                if ($label !== '' && $amount > 0) {
                    $checkout->deductions()->create([
                        'label' => $label,
                        'amount' => $amount,
                    ]);
                }
            }

            $contract->update([
                'status' => 'ended',
                'end_requested_at' => null,
                'planned_end_date' => null,
                'end_note' => null,
                'end_request_seen' => false,
            ]);

            $contract->room->update([
                'status' => 'vacant',
            ]);

            return $contract->fresh(['checkout.deductions', 'room']);
        });
    }
}
