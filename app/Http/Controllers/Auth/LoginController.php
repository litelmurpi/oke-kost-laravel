<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect($request->user()->homePath());
        }

        $demoAccounts = config('okekost.demo') ? [
            ['role' => 'Pemilik', 'email' => 'ratna@okekost.id', 'name' => 'Ratna Ayuningtyas', 'note' => 'Wisma Seturan · 28 kamar, denda, deposit, meter'],
            ['role' => 'Pemilik', 'email' => 'condro@okekost.id', 'name' => 'Condro Sudjarwo', 'note' => 'Kos Putra 43B · 7 kamar, iuran pemuda, tanpa denda'],
            ['role' => 'Penghuni', 'email' => 'dimas@okekost.id', 'name' => 'Dimas Pratama', 'note' => 'Kamar 03 Wisma Seturan · tagihan jatuh tempo besok'],
            ['role' => 'Admin', 'email' => 'admin@okekost.id', 'name' => 'Admin OkeKost', 'note' => 'Kelola pemilik & paket langganan'],
        ] : [];

        return view('auth.login', ['demoAccounts' => $demoAccounts]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $identifier = trim((string) $request->validated('identifier'));
        $password = (string) $request->validated('password');
        $throttleKey = Str::transliterate(Str::lower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik."]);
        }

        $user = $this->findByIdentifier($identifier);
        if (! $user || ! Hash::check($password, $user->password_hash)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Email/nomor HP atau kata sandi salah.']);
        }

        if ($user->isOwner() && ! ($user->owner?->is_active ?? false)) {
            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Akun pemilik sedang dinonaktifkan. Hubungi admin OkeKost.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($user->homePath());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function findByIdentifier(string $identifier): ?User
    {
        $lower = strtolower($identifier);
        $user = User::whereRaw('LOWER(email) = ?', [$lower])->first();
        if ($user) {
            return $user;
        }

        $normalized = Format::normalizePhone($identifier);
        if (strlen($normalized) < 8) {
            return null;
        }

        return User::all()->first(fn (User $u) => Format::normalizePhone($u->phone) === $normalized);
    }
}
