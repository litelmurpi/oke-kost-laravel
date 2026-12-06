<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Property;
use App\Models\SubscriptionPlan;
use App\Services\BillingService;
use App\Services\MeterService;
use App\Services\ReportService;
use App\Services\SubscriptionService;
use App\Support\Clock;
use App\Support\OwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function home(
        Request $request,
        BillingService $billing,
        ReportService $reports,
        MeterService $meter,
    ): View|RedirectResponse {
        $owner = $request->user()->owner;
        $today = Clock::today();
        $billing->runBilling($today, $owner->id);

        $properties = $owner->properties()->orderBy('id')->get();
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return view('owner.no-property');
        }

        $month = $today->format('Y-m');
        $occ = $reports->occupancy($property);
        $inc = $reports->monthIncome($property, $month, $today);
        $todo = $reports->ownerTodo($property, $today);
        $meterProg = $property->electricity_metered ? $meter->meterProgress($property, $today) : null;
        $upcoming = $reports->upcomingDue($property, $today, $property->reminder_days);
        $ending = $reports->endingContracts($property, $today, 30)
            ->filter(fn (array $x) => $x['contract']->end_requested_at === null)
            ->values();

        return view('owner.home', compact(
            'owner', 'properties', 'property', 'today', 'month',
            'occ', 'inc', 'todo', 'meterProg', 'upcoming', 'ending',
        ));
    }

    public function switchProperty(Request $request): RedirectResponse
    {
        $property = Property::findOrFail((int) $request->input('property_id'));
        Gate::authorize('view', $property);
        OwnerContext::setActiveProperty($request, $property->id);

        return back()->with('success', "Beralih ke {$property->name}");
    }

    public function more(Request $request, SubscriptionService $subscription): View
    {
        $owner = $request->user()->owner;
        $properties = $owner->properties()->orderBy('id')->get();
        $property = OwnerContext::activeProperty($request, $owner);
        $sub = $subscription->ownerPlan($owner);

        $pending = $property
            ? Payment::where('status', 'pending')
                ->whereHas('invoice.contract.room', fn ($q) => $q->where('property_id', $property->id))
                ->count()
            : 0;

        return view('owner.more', compact('owner', 'properties', 'property', 'sub', 'pending'));
    }

    public function reports(Request $request, ReportService $reports): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $properties = $owner->properties()->orderBy('id')->get();
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return redirect()->route('owner.home');
        }

        $today = Clock::today();
        $occ = $reports->occupancy($property);
        $series = $reports->incomeSeries($property, $today);
        $onTime = $reports->onTimeRate($property, $today);
        $ending = $reports->endingContracts($property, $today, 45);
        $notOccupied = $property->rooms()->where('status', '!=', 'occupied')->get()->sortBy('room_number', SORT_NATURAL);

        return view('owner.reports', compact('properties', 'property', 'today', 'occ', 'series', 'onTime', 'ending', 'notOccupied'));
    }

    public function cashBook(Request $request, ReportService $reports): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $properties = $owner->properties()->orderBy('id')->get();
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return redirect()->route('owner.home');
        }

        $today = Clock::today();
        $month = $request->query('bulan', $today->format('Y-m'));
        if (! is_string($month) || ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = $today->format('Y-m');
        }

        $book = $reports->cashBook($property, $month);

        return view('owner.cash-book', compact('properties', 'property', 'today', 'month', 'book'));
    }

    public function subscription(Request $request, SubscriptionService $subscription): View
    {
        $owner = $request->user()->owner;
        $plans = SubscriptionPlan::orderBy('min_rooms')->get();
        $sub = $subscription->ownerPlan($owner, $plans);

        return view('owner.subscription', compact('owner', 'plans', 'sub'));
    }

    public function account(): View
    {
        return view('owner.account');
    }
}
