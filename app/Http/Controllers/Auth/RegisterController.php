<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterOwnerRequest;
use App\Services\PlatformService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect($request->user()->homePath());
        }

        return view('auth.register');
    }

    public function store(RegisterOwnerRequest $request, PlatformService $platform): RedirectResponse
    {
        $res = $platform->createOwner($request->validated());
        Auth::login($res['user']);
        $request->session()->regenerate();

        $days = config('okekost.trial_days', 14);

        return redirect()->route('owner.properties.create')
            ->with('success', "Akun dibuat · gratis {$days} hari");
    }
}
