<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterOwnerRequest;
use App\Models\Owner;
use App\Models\SubscriptionPlan;
use App\Services\PlatformService;
use App\Services\SubscriptionService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function home(PlatformService $platform): View
    {
        $today = Clock::today();
        $sum = $platform->platformSummary($today);

        return view('admin.home', compact('today', 'sum'));
    }

    public function owners(Request $request, SubscriptionService $subscription): View
    {
        $q = strtolower(trim((string) $request->query('q', '')));
        $filter = (string) $request->query('status', 'all');
        $plans = SubscriptionPlan::orderBy('min_rooms')->get();

        $all = Owner::with('user')
            ->orderByDesc('joined_at')
            ->get()
            ->map(function (Owner $o) use ($subscription, $plans) {
                return array_merge(['owner' => $o, 'user' => $o->user], $subscription->ownerPlan($o, $plans));
            });

        $match = fn (string $f, Owner $o) => match ($f) {
            'all' => true,
            'inactive' => ! $o->is_active,
            default => $o->is_active && $o->billing_status === $f,
        };

        $counts = [
            'all' => $all->count(),
            'trial' => $all->filter(fn ($r) => $match('trial', $r['owner']))->count(),
            'paid' => $all->filter(fn ($r) => $match('paid', $r['owner']))->count(),
            'overdue' => $all->filter(fn ($r) => $match('overdue', $r['owner']))->count(),
            'inactive' => $all->filter(fn ($r) => $match('inactive', $r['owner']))->count(),
        ];

        $shown = $all->filter(function ($r) use ($match, $filter, $q) {
            if (! $match($filter, $r['owner'])) {
                return false;
            }
            if ($q === '') {
                return true;
            }

            return str_contains(strtolower($r['owner']->business_name), $q)
                || str_contains(strtolower($r['user']->name), $q)
                || str_contains(strtolower($r['user']->email), $q);
        })->values();

        return view('admin.owners.index', compact('q', 'filter', 'counts', 'shown'));
    }

    public function storeOwner(RegisterOwnerRequest $request, PlatformService $platform): RedirectResponse
    {
        $res = $platform->createOwner($request->validated());

        return redirect()->route('admin.owners.show', $res['owner'])
            ->with('success', "{$res['owner']->business_name} ditambahkan · masa coba 14 hari");
    }

    public function showOwner(Owner $owner, SubscriptionService $subscription): View
    {
        $owner->load(['user', 'properties.rooms']);
        $today = Clock::today();
        $sub = $subscription->ownerPlan($owner);

        return view('admin.owners.show', compact('owner', 'today', 'sub'));
    }

    public function toggleOwner(Request $request, Owner $owner, PlatformService $platform): RedirectResponse
    {
        $active = $request->boolean('is_active');
        $platform->setOwnerActive($owner, $active);

        return back()->with('success', $active ? "{$owner->business_name} diaktifkan kembali" : "{$owner->business_name} dinonaktifkan");
    }

    public function updateOwnerBilling(Request $request, Owner $owner, PlatformService $platform): RedirectResponse
    {
        $data = $request->validate([
            'billing_status' => ['required', 'in:trial,paid,overdue'],
        ]);

        $platform->setBillingStatus($owner, $data['billing_status']);
        $label = SubscriptionService::BILLING_STATUS_LABELS[$data['billing_status']];

        return back()->with('success', "Status: {$label}");
    }

    public function plans(SubscriptionService $subscription): View
    {
        $plans = SubscriptionPlan::orderBy('min_rooms')->get();
        $owners = Owner::where('is_active', true)->get();

        $counts = [];
        foreach ($plans as $p) {
            $counts[$p->id] = 0;
        }
        foreach ($owners as $o) {
            $sub = $subscription->ownerPlan($o, $plans);
            $counts[$sub['plan']->id] = ($counts[$sub['plan']->id] ?? 0) + 1;
        }

        return view('admin.plans.index', compact('plans', 'counts'));
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan, PlatformService $platform): RedirectResponse
    {
        $tbd = $request->boolean('price_tbd');
        try {
            $data = $request->validate([
                'min_rooms' => ['required', 'integer', 'min:1', 'max:100'],
                'max_rooms' => ['required', 'integer', 'min:1', 'max:100'],
                'price_per_occupied_room' => [$tbd ? 'nullable' : 'required', 'nullable', 'integer', 'min:0', 'max:1000000'],
            ], [], [
                'min_rooms' => 'jumlah kamar minimum',
                'max_rooms' => 'jumlah kamar maksimum',
                'price_per_occupied_room' => 'harga per kamar',
            ]);

            $platform->updatePlan($plan, [
                'min_rooms' => (int) $data['min_rooms'],
                'max_rooms' => (int) $data['max_rooms'],
                'price_per_occupied_room' => $tbd ? null : (int) $data['price_per_occupied_room'],
            ]);
        } catch (ValidationException|DomainException $exception) {
            $request->session()->flash('editing_plan', $plan->id);

            throw $exception;
        }

        return back()->with('success', "Paket {$plan->name} disimpan");
    }

    public function account(): View
    {
        return view('admin.account');
    }
}
