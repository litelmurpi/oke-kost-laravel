<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role !== $role) {
            abort(403, 'Kamu tidak memiliki akses ke halaman ini.');
        }

        if ($role === 'owner' && ! ($user->owner?->is_active ?? false)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun pemilik sedang dinonaktifkan. Hubungi admin OkeKost.');
        }

        return $next($request);
    }
}
