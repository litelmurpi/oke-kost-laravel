<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9\s-]{7,14}$/'],
        ], [
            'name.required' => 'Isi nama lengkap.',
            'phone.regex' => 'Nomor HP tidak valid.',
        ]);

        $user->update([
            'name' => trim($data['name']),
            'phone' => trim($data['phone']),
        ]);

        if ($user->isTenant() && $user->tenant) {
            $user->tenant->update([
                'name' => trim($data['name']),
                'phone' => trim($data['phone']),
            ]);
        }

        return back()->with('success', 'Profil diperbarui');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'regex:/[0-9]/', 'confirmed'],
        ], [
            'current_password.required' => 'Isi kata sandi saat ini.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.regex' => 'Kata sandi baru harus mengandung angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        if (! Hash::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $user->update(['password_hash' => Hash::make($data['password'])]);

        return back()->with('success', 'Kata sandi diperbarui');
    }
}
