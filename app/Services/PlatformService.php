<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Contract;
use App\Models\Owner;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Clock;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PlatformService
{
    public function __construct(
        private readonly SubscriptionService $subscription,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function platformSummary(?CarbonImmutable $today = null): array
    {
        $today = ($today ?? Clock::today())->startOfDay();
        $plans = SubscriptionPlan::orderBy('min_rooms')->get();
        $owners = Owner::with('user')->get();

        $rows = $owners->map(fn (Owner $o) => array_merge(['owner' => $o], $this->subscription->ownerPlan($o, $plans)));
        $active = $rows->filter(fn (array $r) => $r['owner']->is_active);
        $paying = $owners->filter(fn (Owner $o) => $o->billing_status !== 'trial');
        $retained = $paying->filter(fn (Owner $o) => $o->billing_status === 'paid' && $o->is_active);

        $byPlan = $plans->map(fn (SubscriptionPlan $p) => [
            'plan' => $p,
            'count' => $active->filter(fn (array $r) => $r['plan']->id === $p->id)->count(),
        ]);

        $trialLimit = $today->addDays(10);
        $trialsEnding = $owners->filter(fn (Owner $o) => $o->billing_status === 'trial'
            && $o->trial_ends_at !== null
            && $o->trial_ends_at->lte($trialLimit));

        $revenue = null;
        foreach ($active->filter(fn (array $r) => $r['owner']->billing_status === 'paid') as $r) {
            if ($r['estimate'] !== null) {
                $revenue = ($revenue ?? 0) + $r['estimate'];
            }
        }

        return [
            'owners' => $owners->count(),
            'activeOwners' => $active->count(),
            'rooms' => $active->sum('rooms'),
            'occupied' => $active->sum('occupied'),
            'retention' => $paying->count() ? $retained->count() / $paying->count() : null,
            'byPlan' => $byPlan,
            'overdue' => $owners->filter(fn (Owner $o) => $o->billing_status === 'overdue')->values(),
            'trialsEnding' => $trialsEnding->values(),
            'revenue' => $revenue,
        ];
    }

    /**
     * @param  array{name: string, email: string, phone: string, business_name: string, password: string}  $input
     * @return array{user: User, owner: Owner}
     */
    public function createOwner(array $input, ?CarbonImmutable $today = null): array
    {
        $today = $today ?? Clock::today();

        return DB::transaction(function () use ($input, $today) {
            $email = strtolower(trim($input['email']));
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw new DomainException('Email sudah terdaftar.');
            }
            $digits = preg_replace('/\D/', '', $input['phone']) ?? '';
            $phoneExists = User::all(['id', 'phone'])->contains(fn (User $u) => (preg_replace('/\D/', '', $u->phone) ?? '') === $digits);
            if ($phoneExists) {
                throw new DomainException('Nomor HP sudah terdaftar.');
            }

            $user = User::create([
                'role' => 'owner',
                'name' => trim($input['name']),
                'email' => $email,
                'phone' => trim($input['phone']),
                'password_hash' => Hash::make($input['password']),
                'created_at' => Clock::now()->toDateTimeString(),
            ]);

            $starter = SubscriptionPlan::orderBy('min_rooms')->first();

            $owner = Owner::create([
                'user_id' => $user->id,
                'plan_id' => $starter?->id,
                'business_name' => trim($input['business_name']),
                'is_active' => true,
                'billing_status' => 'trial',
                'trial_ends_at' => $today->addDays((int) config('okekost.trial_days', 14))->toDateString(),
                'joined_at' => $today->toDateString(),
                'ticket_seq' => 0,
            ]);

            return ['user' => $user, 'owner' => $owner];
        });
    }

    /**
     * Aktivasi akun penghuni dengan kode 8-karakter dari pemilik.
     *
     * @param  array{code: string, phone: string, email: string, password: string}  $input
     */
    public function activateTenant(array $input): User
    {
        return DB::transaction(function () use ($input) {
            $code = strtoupper(preg_replace('/\s+/', '', trim($input['code'])) ?? '');
            $tenant = Tenant::where('activation_code', $code)->lockForUpdate()->first();
            if (! $tenant) {
                throw new DomainException('Kode aktivasi tidak ditemukan. Periksa lagi atau minta kode baru ke pemilik.');
            }
            if ($tenant->user_id !== null) {
                throw new DomainException('Kode ini sudah dipakai. Silakan masuk dengan akunmu.');
            }
            if (Format::normalizePhone($tenant->phone) !== Format::normalizePhone($input['phone'])) {
                throw new DomainException('Nomor HP tidak cocok dengan data dari pemilik.');
            }
            $email = strtolower(trim($input['email']));
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw new DomainException('Email sudah terdaftar.');
            }
            if (! Contract::where('tenant_id', $tenant->id)->where('status', 'active')->exists()) {
                throw new DomainException('Sewa untuk kode ini sudah selesai.');
            }
            $owner = $tenant->owner;
            if ($owner && ! $owner->is_active) {
                throw new DomainException('Kos ini sedang tidak aktif di OkeKost. Hubungi pemilik.');
            }

            $user = User::create([
                'role' => 'tenant',
                'name' => $tenant->name,
                'email' => $email,
                'phone' => $tenant->phone,
                'password_hash' => Hash::make($input['password']),
                'created_at' => Clock::now()->toDateTimeString(),
            ]);

            $tenant->update([
                'user_id' => $user->id,
                'email' => $email,
            ]);

            return $user;
        });
    }

    public function setOwnerActive(Owner $owner, bool $active): Owner
    {
        $owner->update(['is_active' => $active]);

        return $owner->fresh();
    }

    public function setBillingStatus(Owner $owner, string $status, ?CarbonImmutable $today = null): Owner
    {
        $today = $today ?? Clock::today();
        $patch = ['billing_status' => $status];
        if ($status === 'trial' && $owner->trial_ends_at === null) {
            $patch['trial_ends_at'] = $today->addDays((int) config('okekost.trial_days', 14))->toDateString();
        }
        $owner->update($patch);

        return $owner->fresh();
    }

    /**
     * @param  array{min_rooms: int, max_rooms: int, price_per_occupied_room: ?int}  $input
     */
    public function updatePlan(SubscriptionPlan $plan, array $input): SubscriptionPlan
    {
        return DB::transaction(function () use ($plan, $input) {
            $min = (int) $input['min_rooms'];
            $max = (int) $input['max_rooms'];
            $price = $input['price_per_occupied_room'];

            if ($min < 1 || $max < $min) {
                throw new DomainException('Batas kamar tidak valid.');
            }
            if ($max > 100) {
                throw new DomainException('Batas maksimal 100 kamar per pemilik.');
            }
            if ($price !== null && $price < 0) {
                throw new DomainException('Harga tidak boleh negatif.');
            }

            $all = SubscriptionPlan::orderBy('min_rooms')->get()->map(function (SubscriptionPlan $p) use ($plan, $min, $max) {
                return (object) [
                    'id' => $p->id,
                    'name' => $p->name,
                    'min_rooms' => $p->id === $plan->id ? $min : $p->min_rooms,
                    'max_rooms' => $p->id === $plan->id ? $max : $p->max_rooms,
                ];
            })->sortBy('min_rooms')->values();

            for ($i = 1; $i < $all->count(); $i++) {
                if ($all[$i]->min_rooms !== $all[$i - 1]->max_rooms + 1) {
                    throw new DomainException("Rentang {$all[$i - 1]->name} dan {$all[$i]->name} harus bersambung (mis. 1–10, lalu 11–30).");
                }
            }
            if ($all->first()->min_rooms !== 1) {
                throw new DomainException('Paket terkecil harus mulai dari 1 kamar.');
            }

            $plan->update([
                'min_rooms' => $min,
                'max_rooms' => $max,
                'price_per_occupied_room' => $price,
            ]);

            return $plan->fresh();
        });
    }
}
