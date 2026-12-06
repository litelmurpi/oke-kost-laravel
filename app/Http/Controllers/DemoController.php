<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BillingService;
use App\Support\Clock;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    public function shift(Request $request, BillingService $billing): RedirectResponse
    {
        abort_unless(config('okekost.demo'), 404);

        $today = Clock::today();
        $days = (int) $request->input('days', 0);
        $months = (int) $request->input('months', 0);

        $next = $today->addDays($days)->addMonthsNoOverflow($months);
        $request->session()->put('demo_today', $next->toDateString());

        $created = $billing->runBilling($next);
        $msg = $created->isNotEmpty()
            ? "{$created->count()} tagihan baru terbit otomatis"
            : 'Tanggal simulasi: '.Format::dateLong($next);

        return back()->with('success', $msg);
    }

    public function switchAccount(Request $request): RedirectResponse
    {
        abort_unless(config('okekost.demo'), 404);

        $email = strtolower(trim((string) $request->input('email')));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return back()->with('error', 'Akun demo tidak ditemukan.');
        }

        if ($user->isOwner() && ! ($user->owner?->is_active ?? false)) {
            return back()->with('error', 'Akun ini sedang dinonaktifkan.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('active_property_id');

        return redirect($user->homePath());
    }

    public function reset(Request $request): RedirectResponse
    {
        abort_unless(config('okekost.demo'), 404);

        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Data demo dikembalikan ke awal');
    }
}
