<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\Fee;
use App\Models\Owner;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Services\BillingService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Kos43BSeeder extends Seeder
{
    public function run(): void
    {
        $today = CarbonImmutable::parse((string) config('okekost.seed_today', '2026-10-20'), 'Asia/Jakarta');
        CarbonImmutable::setTestNow($today->setTime(10, 0));

        $billing = app(BillingService::class);
        $paymentService = app(PaymentService::class);

        $condroUser = User::create([
            'role' => 'owner',
            'name' => 'Condro Sudjarwo',
            'email' => 'condro@okekost.id',
            'phone' => '0811282701',
            'password_hash' => Hash::make('demo123'),
            'created_at' => '2026-03-01 09:00:00',
        ]);

        $owner = Owner::create([
            'user_id' => $condroUser->id,
            'plan_id' => 1,
            'business_name' => 'Kos Putra 43B',
            'billing_status' => 'paid',
            'is_active' => true,
            'joined_at' => '2026-03-01',
            'ticket_seq' => 3,
        ]);

        $kp = Property::create([
            'owner_id' => $owner->id,
            'code' => 'KP43B',
            'name' => 'Kos Putra 43B',
            'address' => 'Jl. Tambaksari No.43B, RT.22/RW.61, Dero, Tambakboyo, Depok, Sleman',
            'bank_name' => 'BRI',
            'bank_account_number' => '002101234567501',
            'bank_account_holder' => 'Condro Sudjarwo',
            'late_fee_enabled' => false,
            'late_fee_per_day' => 5000,
            'late_fee_grace_days' => 0,
            'late_fee_max_days' => 30,
            'deposit_enabled' => false,
            'deposit_months' => 0,
            'reminder_days' => 14,
            'electricity_metered' => false,
            'electricity_rate_per_kwh' => 1500,
            'created_at' => '2026-03-01',
        ]);

        Fee::create(['property_id' => $kp->id, 'name' => 'Iuran Pemuda RT Dero', 'amount' => 5000]);
        Fee::create(['property_id' => $kp->id, 'name' => 'Retribusi Kebersihan & Sampah', 'amount' => 15000]);

        $rooms = [];
        for ($i = 1; $i <= 7; $i++) {
            $num = sprintf('K-%02d', $i);
            $isMaint = $i === 6;
            $isSpecial = $i === 7;
            $room = Room::create([
                'property_id' => $kp->id,
                'room_number' => $num,
                'floor' => $i <= 4 ? 1 : 2,
                'size' => $isSpecial ? '3.5×4 m' : '3×3 m',
                'rent' => $isSpecial ? 1500000 : 650000,
                'facilities' => $isSpecial
                    ? ['AC 0.5 PK', 'Kamar mandi dalam', 'Springbed', 'Meja belajar']
                    : ['Kasur busa', 'Lemari kayu', 'Meja belajar', 'Kamar mandi luar'],
                'status' => $isMaint ? 'maintenance' : 'vacant',
                'maintenance_note' => $isMaint ? 'Pengecatan dinding dan engsel jendela' : null,
                'maintenance_since' => $isMaint ? '2026-10-15' : null,
                'meter_start' => 0,
            ]);

            if ($num === 'K-04') {
                Fee::create([
                    'property_id' => $kp->id,
                    'room_id' => $room->id,
                    'name' => 'Listrik alat besar',
                    'amount' => 50000,
                ]);
            }

            $rooms[$num] = $room;
        }

        $tenantsSpec = [
            ['room' => 'K-01', 'name' => 'Andi Setiawan', 'phone' => '081322220001', 'start' => '2026-08-03', 'cycle' => 1, 'term' => 6, 'code' => 'KP43B001', 'unpaid' => false],
            ['room' => 'K-02', 'name' => 'Bima Aditya', 'phone' => '081322220002', 'start' => '2026-04-21', 'cycle' => 3, 'term' => 12, 'code' => 'KP43B002', 'unpaid' => false],
            ['room' => 'K-03', 'name' => 'Candra Wijaya', 'phone' => '081322220003', 'start' => '2026-05-02', 'cycle' => 6, 'term' => 12, 'code' => 'KP43B003', 'unpaid' => false],
            ['room' => 'K-04', 'name' => 'Dimas Haryanto', 'phone' => '081322220004', 'start' => '2026-09-27', 'cycle' => 1, 'term' => 6, 'code' => 'KP43B004', 'unpaid' => true],
            ['room' => 'K-05', 'name' => 'Eko Prabowo', 'phone' => '081322220005', 'start' => '2026-06-15', 'cycle' => 3, 'term' => 6, 'code' => 'KP43B005', 'unpaid' => true],
        ];

        $contracts = [];
        foreach ($tenantsSpec as $spec) {
            $room = $rooms[$spec['room']];
            $tenant = Tenant::create([
                'owner_id' => $owner->id,
                'name' => $spec['name'],
                'phone' => $spec['phone'],
                'activation_code' => $spec['code'],
            ]);
            $contract = Contract::create([
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'start_date' => $spec['start'],
                'term_months' => $spec['term'],
                'cycle_months' => (string) $spec['cycle'],
                'rent' => $room->rent,
                'deposit' => 0,
                'status' => 'active',
                'created_at' => $spec['start'].' 09:00:00',
            ]);
            $room->update(['status' => 'occupied']);
            $contracts[$spec['room']] = ['contract' => $contract, 'spec' => $spec];
        }

        // Terbitkan semua tagihan sampai SEED_TODAY
        $billing->runBilling($today, $owner->id);

        foreach ($contracts as $item) {
            /** @var Contract $contract */
            $contract = $item['contract'];
            $spec = $item['spec'];
            $invoices = $contract->invoices()->orderBy('period_index')->get();
            $lastIdx = $invoices->max('period_index');

            foreach ($invoices as $inv) {
                if ($spec['unpaid'] && $inv->period_index === $lastIdx) {
                    continue;
                }
                $payDate = $inv->due_date->subDays(1);
                if ($payDate->lt($inv->issue_date)) {
                    $payDate = $inv->issue_date;
                }
                if ($payDate->gt($today)) {
                    $payDate = $today;
                }
                $total = $billing->subtotal($inv);
                $payment = $paymentService->submitPayment(
                    $inv,
                    $total,
                    $payDate,
                    null,
                    null,
                    [
                        'kind' => 'demo',
                        'bank' => 'BRI',
                        'amount' => $total,
                        'at' => $payDate->toDateString().'T10:15:00',
                        'ref' => (string) (430000000 + $inv->id),
                    ],
                    $payDate->setTime(10, 15),
                );
                $paymentService->approvePayment($payment, $condroUser, false, $payDate->setTime(18, 0));
            }
        }

        // Keluhan contoh Kos Putra 43B
        $t1 = Ticket::create([
            'code' => 'TCK-202610-001',
            'contract_id' => $contracts['K-01']['contract']->id,
            'category' => 'fasilitas',
            'title' => 'Jendela kamar susah ditutup',
            'description' => 'Kunci jendela agak macet saat hujan.',
            'photos' => [],
            'status' => 'done',
            'created_at' => '2026-10-02 17:00:00',
            'closed_at' => '2026-10-03 08:30:00',
        ]);
        $t1->updates()->create([
            'author_role' => 'owner',
            'message' => 'Sudah Bapak perbaiki, dikasih pelumas.',
            'status_after' => 'done',
            'created_at' => '2026-10-03 08:30:00',
        ]);

        $t2 = Ticket::create([
            'code' => 'TCK-202610-002',
            'contract_id' => $contracts['K-04']['contract']->id,
            'category' => 'air',
            'title' => 'Kran air wastafel menetes',
            'description' => 'Kran wastafel luar tidak bisa ditutup rapat.',
            'photos' => [],
            'status' => 'in_progress',
            'created_at' => '2026-10-15 13:00:00',
        ]);
        $t2->updates()->create([
            'author_role' => 'owner',
            'message' => 'Sudah dibelikan karet seal baru, sore ini dipasang.',
            'status_after' => 'in_progress',
            'created_at' => '2026-10-15 15:00:00',
        ]);

        CarbonImmutable::setTestNow();
    }
}
