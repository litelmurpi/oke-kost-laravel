<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateTenantRequest;
use App\Services\PlatformService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivateController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect($request->user()->homePath());
        }

        return view('auth.activate');
    }

    public function store(ActivateTenantRequest $request, PlatformService $platform): RedirectResponse
    {
        $user = $platform->activateTenant($request->validated());
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('tenant.home')
            ->with('success', 'Akun aktif. Selamat datang!');
    }
}
