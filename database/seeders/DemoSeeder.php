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
use App\Services\MeterService;
use App\Services\OccupancyService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $today = CarbonImmutable::parse((string) config('okekost.seed_today', '2026-10-20'), 'Asia/Jakarta');
        CarbonImmutable::setTestNow($today->setTime(10, 0));

        $billing = app(BillingService::class);
        $meter = app(MeterService::class);
        $paymentService = app(PaymentService::class);
        $occupancy = app(OccupancyService::class);

        $passwordHash = Hash::make('demo123');

        // 1. Pemilik demo utama: Ratna (Wisma Seturan, 28 kamar)
        $ratnaUser = User::create([
            'role' => 'owner',
            'name' => 'Ratna Ayuningtyas',
            'email' => 'ratna@okekost.id',
            'phone' => '081200001001',
            'password_hash' => $passwordHash,
            'created_at' => '2025-12-15 09:00:00',
        ]);

        $ratna = Owner::create([
            'user_id' => $ratnaUser->id,
            'plan_id' => 2,
            'business_name' => 'Wisma Seturan',
            'billing_status' => 'paid',
            'is_active' => true,
            'joined_at' => '2025-12-15',
            'ticket_seq' => 31,
        ]);

        // 8 pemilik ringkas untuk dasbor admin
        $snapshotOwners = [
            ['name' => 'Hendra Santoso', 'email' => 'hendra@okekost.id', 'phone' => '081200001003', 'business' => 'Kos Putri Babarsari', 'billing' => 'trial', 'trial' => '2026-10-28', 'joined' => '2026-10-14', 'active' => true, 'plan' => 2, 'snap' => ['rooms' => 14, 'occupied' => 11, 'city' => 'Babarsari, Sleman']],
            ['name' => 'Bambang Wijaya', 'email' => 'bambang@okekost.id', 'phone' => '081200001004', 'business' => 'Griya Condongcatur', 'billing' => 'overdue', 'trial' => null, 'joined' => '2026-02-03', 'active' => false, 'plan' => 3, 'snap' => ['rooms' => 41, 'occupied' => 35, 'city' => 'Condongcatur, Sleman']],
            ['name' => 'Sri Mulyani', 'email' => 'sri@okekost.id', 'phone' => '081200001005', 'business' => 'Wisma Pogung Asri', 'billing' => 'paid', 'trial' => null, 'joined' => '2026-01-20', 'active' => true, 'plan' => 2, 'snap' => ['rooms' => 22, 'occupied' => 20, 'city' => 'Pogung, Sleman']],
            ['name' => 'Agus Salim', 'email' => 'agus@okekost.id', 'phone' => '081200001006', 'business' => 'Kos Mrican Indah', 'billing' => 'paid', 'trial' => null, 'joined' => '2026-04-11', 'active' => true, 'plan' => 3, 'snap' => ['rooms' => 35, 'occupied' => 31, 'city' => 'Mrican, Sleman']],
            ['name' => 'Rina Kusuma', 'email' => 'rina@okekost.id', 'phone' => '081200001007', 'business' => 'Kos Karangmalang', 'billing' => 'paid', 'trial' => null, 'joined' => '2026-05-02', 'active' => true, 'plan' => 2, 'snap' => ['rooms' => 18, 'occupied' => 15, 'city' => 'Karangmalang, Sleman']],
            ['name' => 'Joko Susilo', 'email' => 'joko@okekost.id', 'phone' => '081200001008', 'business' => 'Kos Pelem Kecut', 'billing' => 'paid', 'trial' => null, 'joined' => '2026-06-18', 'active' => true, 'plan' => 1, 'snap' => ['rooms' => 8, 'occupied' => 7, 'city' => 'Pelem Kecut, Sleman']],
            ['name' => 'Lina Marlina', 'email' => 'lina@okekost.id', 'phone' => '081200001009', 'business' => 'Kontrakan Jakal 12', 'billing' => 'trial', 'trial' => '2026-11-01', 'joined' => '2026-10-18', 'active' => true, 'plan' => 1, 'snap' => ['rooms' => 6, 'occupied' => 4, 'city' => 'Jl. Kaliurang, Sleman']],
            ['name' => 'Teguh Prakoso', 'email' => 'teguh@okekost.id', 'phone' => '081200001010', 'business' => 'Graha Sagan', 'billing' => 'paid', 'trial' => null, 'joined' => '2026-02-27', 'active' => true, 'plan' => 3, 'snap' => ['rooms' => 60, 'occupied' => 54, 'city' => 'Sagan, Yogyakarta']],
        ];

        foreach ($snapshotOwners as $so) {
            $u = User::create([
                'role' => 'owner',
                'name' => $so['name'],
                'email' => $so['email'],
                'phone' => $so['phone'],
                'password_hash' => $passwordHash,
                'created_at' => $so['joined'].' 09:00:00',
            ]);
            Owner::create([
                'user_id' => $u->id,
                'plan_id' => $so['plan'],
                'business_name' => $so['business'],
                'billing_status' => $so['billing'],
                'trial_ends_at' => $so['trial'],
                'is_active' => $so['active'],
                'joined_at' => $so['joined'],
                'snapshot' => $so['snap'],
                'ticket_seq' => 0,
            ]);
        }

        // Properti Wisma Seturan
        $ws = Property::create([
            'owner_id' => $ratna->id,
            'code' => 'WS',
            'name' => 'Wisma Seturan',
            'address' => 'Jl. Seturan Raya No. 12, Caturtunggal, Depok, Sleman',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Ratna Ayuningtyas',
            'late_fee_enabled' => true,
            'late_fee_per_day' => 10000,
            'late_fee_grace_days' => 0,
            'late_fee_max_days' => 30,
            'deposit_enabled' => true,
            'deposit_months' => 1,
            'reminder_days' => 7,
            'electricity_metered' => true,
            'electricity_rate_per_kwh' => 1444,
            'created_at' => '2025-12-15',
        ]);

        Fee::create(['property_id' => $ws->id, 'name' => 'WiFi', 'amount' => 50000]);
        Fee::create(['property_id' => $ws->id, 'name' => 'Kebersihan', 'amount' => 25000]);

        $acRooms = ['07', '08', '12', '14', '20', '21', '22', '26', '27', '28'];
        $maintRooms = [
            '05' => ['Cat ulang dinding', '2026-10-05'],
            '11' => ['Atap bocor saat hujan', '2026-10-10'],
            '19' => ['Ganti kasur & lemari', '2026-10-14'],
        ];

        $rooms = [];
        for ($i = 1; $i <= 28; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $floor = $i <= 14 ? 1 : 2;
            $hasAc = in_array($num, $acRooms, true);
            $maint = $maintRooms[$num] ?? null;

            $rooms[$num] = Room::create([
                'property_id' => $ws->id,
                'room_number' => $num,
                'floor' => $floor,
                'size' => $floor === 1 ? '3×4 m' : '3×3,5 m',
                'rent' => $hasAc ? 1100000 : ($floor === 1 ? 850000 : 900000),
                'facilities' => array_merge(['Kamar mandi dalam', 'Kasur', 'Lemari', 'Meja belajar'], $hasAc ? ['AC'] : []),
                'status' => $maint ? 'maintenance' : 'vacant',
                'maintenance_note' => $maint[0] ?? null,
                'maintenance_since' => $maint[1] ?? null,
                'meter_start' => 3000 + (abs(crc32("m{$num}")) % 2000),
            ]);
        }

        // Penghuni lama kamar 02 (sudah check-out 2026-08-31)
        $wahyuTenant = Tenant::create([
            'owner_id' => $ratna->id,
            'name' => 'Wahyu Hidayat',
            'phone' => '081311110002',
            'activation_code' => 'WS02OLD1',
        ]);
        $wahyuContract = Contract::create([
            'room_id' => $rooms['02']->id,
            'tenant_id' => $wahyuTenant->id,
            'start_date' => '2026-03-01',
            'term_months' => 6,
            'cycle_months' => '1',
            'rent' => $rooms['02']->rent,
            'deposit' => $rooms['02']->rent,
            'status' => 'active',
            'created_at' => '2026-03-01 09:00:00',
        ]);
        $rooms['02']->update(['status' => 'occupied']);
        $billing->runBilling(CarbonImmutable::parse('2026-08-31', 'Asia/Jakarta'), $ratna->id);
        foreach ($wahyuContract->invoices()->get() as $inv) {
            $pay = $paymentService->submitPayment($inv, $billing->subtotal($inv), $inv->due_date, null, null, ['kind' => 'demo', 'bank' => 'BCA', 'amount' => $billing->subtotal($inv), 'at' => $inv->due_date->toDateString().'T10:00:00', 'ref' => (string) (100000000 + $inv->id)], $inv->due_date->setTime(10, 0));
            $paymentService->approvePayment($pay, $ratnaUser, false, $inv->due_date->setTime(18, 0));
        }
        $occupancy->checkout(
            $wahyuContract,
            CarbonImmutable::parse('2026-08-31', 'Asia/Jakarta'),
            [['label' => 'Duplikat kunci hilang', 'amount' => 50000]],
            false,
            'Kamar bersih, kunci hilang 1.',
            CarbonImmutable::parse('2026-08-31', 'Asia/Jakarta'),
        );

        $wsTenants = [
            ['room' => '01', 'name' => 'Rizky Hidayat', 'phone' => '081311110001', 'start' => '2026-03-02', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '03', 'name' => 'Dimas Pratama', 'phone' => '081311110003', 'start' => '2026-05-20', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => 'unpaid', 'email' => 'dimas@okekost.id'],
            ['room' => '04', 'name' => 'Salsabila Nur', 'phone' => '081311110004', 'start' => '2026-01-06', 'cycle' => 6, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '06', 'name' => 'Bayu Saputra', 'phone' => '081311110006', 'start' => '2026-02-01', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '07', 'name' => 'Aulia Fitri', 'phone' => '081311110007', 'start' => '2026-07-15', 'cycle' => 1, 'term' => 6, 'habit' => 'punctual', 'current' => ['pending' => '2026-10-16', 'amount' => 'subtotal', 'note' => 'Maaf telat sehari, Bu.']],
            ['room' => '08', 'name' => 'Nadia Kirana', 'phone' => '081311110008', 'start' => '2026-05-05', 'cycle' => 1, 'term' => 6, 'habit' => 'punctual', 'current' => null],
            ['room' => '10', 'name' => 'Fajar Ardiansyah', 'phone' => '081311110010', 'start' => '2026-04-12', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => ['pending' => '2026-10-18', 'amount' => 'total']],
            ['room' => '12', 'name' => 'Putri Lestari', 'phone' => '081311110012', 'start' => '2026-02-09', 'cycle' => 3, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '13', 'name' => 'Galih Ramadhan', 'phone' => '081311110013', 'start' => '2026-06-03', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '14', 'name' => 'Intan Permata', 'phone' => '081311110014', 'start' => '2026-03-17', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => ['pending' => '2026-10-17', 'amount' => 'total']],
            ['room' => '15', 'name' => 'Yoga Prasetyo', 'phone' => '081311110015', 'start' => '2026-01-10', 'cycle' => 1, 'term' => 12, 'habit' => 'late', 'current' => 'unpaid'],
            ['room' => '17', 'name' => 'Citra Maharani', 'phone' => '081311110017', 'start' => '2026-08-22', 'cycle' => 1, 'term' => 6, 'habit' => 'punctual', 'current' => 'unpaid'],
            ['room' => '18', 'name' => 'Hendra Kurniawan', 'phone' => '081311110018', 'start' => '2026-04-25', 'cycle' => 3, 'term' => 12, 'habit' => 'punctual', 'current' => 'unpaid'],
            ['room' => '20', 'name' => 'Anisa Rahmawati', 'phone' => '081311110020', 'start' => '2026-09-01', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '21', 'name' => 'Reza Firmansyah', 'phone' => '081311110021', 'start' => '2026-03-08', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '22', 'name' => 'Dewi Anggraini', 'phone' => '081311110022', 'start' => '2026-06-18', 'cycle' => 1, 'term' => 6, 'habit' => 'punctual', 'current' => ['pending' => '2026-10-18', 'amount' => 'total', 'note' => 'Transfer dari rekening ayah.']],
            ['room' => '23', 'name' => 'Arif Nugroho', 'phone' => '081311110023', 'start' => '2026-02-14', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '24', 'name' => 'Laras Wulandari', 'phone' => '081311110024', 'start' => '2026-07-28', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '25', 'name' => 'Kevin Saputro', 'phone' => '081311110025', 'start' => '2026-05-11', 'cycle' => 1, 'term' => 12, 'habit' => 'late', 'current' => 'unpaid'],
            ['room' => '26', 'name' => 'Maya Sari', 'phone' => '081311110026', 'start' => '2026-01-26', 'cycle' => 1, 'term' => 12, 'habit' => 'punctual', 'current' => 'unpaid'],
            ['room' => '27', 'name' => 'Bagus Wicaksono', 'phone' => '081311110027', 'start' => '2026-04-04', 'cycle' => 3, 'term' => 12, 'habit' => 'punctual', 'current' => null],
            ['room' => '28', 'name' => 'Tiara Putri', 'phone' => '081311110028', 'start' => '2026-08-30', 'cycle' => 1, 'term' => 6, 'habit' => 'punctual', 'current' => null],
        ];

        $octRead = ['01', '03', '04', '06', '07', '08', '10', '12', '13', '14', '22', '27'];
        $banks = ['BCA', 'BRI', 'Mandiri', 'BNI', 'BSI'];

        $dimasUser = User::create([
            'role' => 'tenant',
            'name' => 'Dimas Pratama',
            'email' => 'dimas@okekost.id',
            'phone' => '081311110003',
            'password_hash' => $passwordHash,
            'created_at' => '2026-05-20 09:00:00',
        ]);

        $roomContracts = [];
        foreach ($wsTenants as $idx => $spec) {
            $room = $rooms[$spec['room']];
            $isDimas = ($spec['email'] ?? null) === 'dimas@okekost.id';
            $tenant = Tenant::create([
                'owner_id' => $ratna->id,
                'user_id' => $isDimas ? $dimasUser->id : null,
                'name' => $spec['name'],
                'phone' => $spec['phone'],
                'email' => $spec['email'] ?? null,
                'activation_code' => sprintf('WS%02dACT%d', (int) $spec['room'], $idx % 9 + 1),
            ]);

            $contract = Contract::create([
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'start_date' => $spec['start'],
                'term_months' => $spec['term'],
                'cycle_months' => (string) $spec['cycle'],
                'rent' => $room->rent,
                'deposit' => $room->rent,
                'status' => 'active',
                'created_at' => $spec['start'].' 09:00:00',
            ]);
            $room->update(['status' => 'occupied']);
            $roomContracts[$spec['room']] = ['contract' => $contract, 'room' => $room, 'tenant' => $tenant, 'spec' => $spec];
        }

        // Jalankan siklus bulanan (01..10): tagihan awal -> catat meter -> runBilling -> bayar tagihan yang sudah jatuh jadwalnya
        $billing->runBilling(CarbonImmutable::parse('2026-01-31', 'Asia/Jakarta'), $ratna->id);

        $months = ['2026-02', '2026-03', '2026-04', '2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10'];
        $meterVals = [];
        foreach ($months as $m) {
            $monthLimit = CarbonImmutable::parse("{$m}-28", 'Asia/Jakarta')->min($today);
            $billing->runBilling($monthLimit, $ratna->id);

            foreach ($roomContracts as $rc) {
                $num = $rc['room']->room_number;
                $startDate = $rc['spec']['start'];
                $readDay = $m === '2026-10' ? 12 + (abs(crc32($num)) % 6) : 12;
                $readDate = CarbonImmutable::parse("{$m}-".str_pad((string) $readDay, 2, '0', STR_PAD_LEFT), 'Asia/Jakarta');
                if ($readDate->toDateString() <= $startDate || $readDate->gt($today)) {
                    continue;
                }
                if ($m === '2026-10' && ! in_array($num, $octRead, true)) {
                    continue;
                }
                $prev = $meterVals[$num] ?? (float) $rc['room']->meter_start;
                $next = $prev + 48 + (abs(crc32("{$num}{$m}")) % 62);
                $meterVals[$num] = $next;

                CarbonImmutable::setTestNow($readDate->setTime(10, 0));
                $meter->recordReading($rc['room'], $next, $m, $readDate);
            }

            // Bayar tagihan yang sudah terbit sampai $monthLimit
            foreach ($roomContracts as $rc) {
                /** @var Contract $contract */
                $contract = $rc['contract'];
                $spec = $rc['spec'];
                $invoices = $contract->invoices()->with('items', 'payments')->orderBy('period_index')->get();
                $lastIdx = 0;
                $totalPeriods = (int) ceil($spec['term'] / $spec['cycle']);
                for ($pi = 0; $pi < $totalPeriods; $pi++) {
                    $d = CarbonImmutable::parse($spec['start'], 'Asia/Jakarta')->addMonthsNoOverflow($pi * $spec['cycle']);
                    $iss = $d->subDays($ws->reminder_days);
                    if ($iss->lt(CarbonImmutable::parse($spec['start'], 'Asia/Jakarta'))) {
                        $iss = CarbonImmutable::parse($spec['start'], 'Asia/Jakarta');
                    }
                    if ($iss->lte($today)) {
                        $lastIdx = $pi;
                    }
                }

                foreach ($invoices as $inv) {
                    if ($inv->status !== 'open' || $inv->payments->isNotEmpty()) {
                        continue;
                    }
                    $isCurrent = $inv->period_index === $lastIdx;
                    $cur = $isCurrent ? $spec['current'] : null;
                    if ($cur === 'unpaid') {
                        continue;
                    }

                    if (is_array($cur)) {
                        $payDate = CarbonImmutable::parse($cur['pending'], 'Asia/Jakarta');
                    } elseif ($inv->period_index === 0) {
                        $payDate = $inv->due_date;
                    } elseif ($spec['habit'] === 'late') {
                        $payDate = $inv->due_date->addDays(2 + ($inv->id % 4));
                    } else {
                        $payDate = $inv->due_date->subDays($inv->id % 5);
                    }

                    if ($payDate->lt($inv->issue_date)) {
                        $payDate = $inv->issue_date;
                    }
                    if ($payDate->gt($monthLimit)) {
                        continue;
                    }

                    $amount = (is_array($cur) && $cur['amount'] === 'subtotal')
                        ? $billing->subtotal($inv)
                        : $billing->total($inv, $ws, $payDate);

                    $bank = $banks[abs(crc32($rc['tenant']->name)) % count($banks)];
                    $timeStr = sprintf('%02d:%02d:00', 8 + ($inv->id % 12), ($inv->id * 7) % 60);
                    $pay = $paymentService->submitPayment(
                        $inv,
                        $amount,
                        $payDate,
                        is_array($cur) ? ($cur['note'] ?? null) : null,
                        null,
                        [
                            'kind' => 'demo',
                            'bank' => $bank,
                            'amount' => $amount,
                            'at' => $payDate->toDateString().'T'.$timeStr,
                            'ref' => (string) (100000000 + (abs(crc32($inv->code)) % 899999999)),
                        ],
                        CarbonImmutable::parse($payDate->toDateString().' '.$timeStr, 'Asia/Jakarta'),
                    );

                    if (! is_array($cur)) {
                        $paymentService->approvePayment($pay, $ratnaUser, false, $payDate->setTime(19, 30));
                    }
                }
            }
        }

        CarbonImmutable::setTestNow($today->setTime(10, 0));
        $billing->runBilling($today, $ratna->id);

        // Keluhan Wisma Seturan
        $wsTickets = [
            ['room' => '12', 'seq' => 31, 'cat' => 'air', 'title' => 'Kran kamar mandi bocor, air menetes terus', 'desc' => 'Kran di wastafel kamar mandi tidak bisa ditutup rapat sejak semalam. Airnya menetes terus dan lantainya jadi licin.', 'at' => '2026-10-19 08:41:00', 'status' => 'new', 'updates' => []],
            ['room' => '03', 'seq' => 29, 'cat' => 'listrik', 'title' => 'Lampu teras lantai 2 mati', 'desc' => 'Lampu di teras depan kamar 03–06 mati sejak Sabtu malam. Lorong jadi gelap kalau pulang malam.', 'at' => '2026-10-17 20:05:00', 'status' => 'in_progress', 'updates' => [['at' => '2026-10-18 09:12:00', 'by' => 'owner', 'status' => 'in_progress', 'text' => 'Terima kasih infonya. Tukang dijadwalkan Sabtu, 24 Okt pukul 10.00.']]],
            ['room' => '21', 'seq' => 28, 'cat' => 'internet', 'title' => 'WiFi sering putus di atas jam 10 malam', 'desc' => 'Sinyal WiFi di lantai 2 hilang-timbul tiap malam, terutama setelah jam 10. Sudah coba restart HP tetap sama.', 'at' => '2026-10-16 22:30:00', 'status' => 'in_progress', 'updates' => [['at' => '2026-10-17 08:30:00', 'by' => 'owner', 'status' => 'in_progress', 'text' => 'Sudah saya laporkan ke provider. Menunggu jadwal teknisi.']]],
            ['room' => '08', 'seq' => 27, 'cat' => 'fasilitas', 'title' => 'Engsel pintu lemari lepas', 'desc' => 'Pintu lemari sebelah kiri engselnya copot.', 'at' => '2026-10-08 16:00:00', 'status' => 'done', 'updates' => [['at' => '2026-10-08 19:00:00', 'by' => 'owner', 'status' => 'in_progress', 'text' => 'Besok pagi saya cek.'], ['at' => '2026-10-09 10:20:00', 'by' => 'owner', 'status' => 'done', 'text' => 'Engsel sudah diganti baru.']]],
            ['room' => '15', 'seq' => 26, 'cat' => 'air', 'title' => 'Air kamar mandi kecil', 'desc' => 'Aliran air shower kecil sekali sejak kemarin.', 'at' => '2026-09-28 07:15:00', 'status' => 'done', 'updates' => [['at' => '2026-09-28 09:00:00', 'by' => 'owner', 'status' => 'in_progress', 'text' => null], ['at' => '2026-09-30 15:00:00', 'by' => 'owner', 'status' => 'done', 'text' => 'Pompa air sudah diservis.']]],
            ['room' => '22', 'seq' => 25, 'cat' => 'kebersihan', 'title' => 'Tempat sampah lantai 2 penuh', 'desc' => 'Tempat sampah bersama belum diangkut 3 hari.', 'at' => '2026-09-20 18:00:00', 'status' => 'done', 'updates' => [['at' => '2026-09-21 08:00:00', 'by' => 'owner', 'status' => 'done', 'text' => 'Sudah diangkut. Jadwal angkut sekarang Senin & Kamis.']]],
            ['room' => '01', 'seq' => 24, 'cat' => 'listrik', 'title' => 'Stopkontak dekat meja tidak berfungsi', 'desc' => 'Charger laptop tidak mengisi di stopkontak dekat meja.', 'at' => '2026-09-11 13:00:00', 'status' => 'done', 'updates' => [['at' => '2026-09-11 16:00:00', 'by' => 'owner', 'status' => 'in_progress', 'text' => null], ['at' => '2026-09-13 11:00:00', 'by' => 'owner', 'status' => 'done', 'text' => 'Stopkontak diganti.']]],
            ['room' => '26', 'seq' => 23, 'cat' => 'fasilitas', 'title' => 'AC kurang dingin', 'desc' => 'AC sudah dinyalakan 18°C tapi tetap tidak dingin.', 'at' => '2026-08-25 21:00:00', 'status' => 'done', 'updates' => [['at' => '2026-08-26 09:00:00', 'by' => 'owner', 'status' => 'in_progress', 'text' => 'Teknisi AC datang Kamis.'], ['at' => '2026-08-28 14:00:00', 'by' => 'owner', 'status' => 'done', 'text' => 'AC sudah dicuci & isi freon.']]],
        ];

        foreach ($wsTickets as $ts) {
            $contractId = $roomContracts[$ts['room']]['contract']->id;
            $ym = substr(str_replace('-', '', $ts['at']), 0, 6);
            $lastUpdate = $ts['updates'][count($ts['updates']) - 1] ?? null;
            $ticket = Ticket::create([
                'code' => sprintf('TCK-%s-%03d', $ym, $ts['seq']),
                'contract_id' => $contractId,
                'category' => $ts['cat'],
                'title' => $ts['title'],
                'description' => $ts['desc'],
                'photos' => [],
                'status' => $ts['status'],
                'created_at' => $ts['at'],
                'closed_at' => $ts['status'] === 'done' && $lastUpdate ? $lastUpdate['at'] : null,
            ]);
            foreach ($ts['updates'] as $u) {
                $ticket->updates()->create([
                    'author_role' => $u['by'],
                    'message' => $u['text'],
                    'status_after' => $u['status'],
                    'created_at' => $u['at'],
                ]);
            }
        }

        CarbonImmutable::setTestNow();
    }
}
