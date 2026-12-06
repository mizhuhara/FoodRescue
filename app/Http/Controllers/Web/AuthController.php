<?php

namespace App\Http\Controllers\Web;

use App\Enums\PartnerStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('web.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $request->session()->regenerate();

        $user = $request->user();

        if ($user?->role === UserRole::Admin) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user?->role === UserRole::Partner) {
            return redirect()->intended(route('partner.dashboard'));
        }

        return redirect()->intended(route('home'));
    }

    public function showRegister(): View
    {
        return view('web.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:CUSTOMER,PARTNER'],
            'business_name' => ['required_if:role,PARTNER', 'nullable', 'string', 'max:255'],
            'address' => ['required_if:role,PARTNER', 'nullable', 'string', 'max:500'],
        ]);

        $role = UserRole::from($validated['role']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => $role,
        ]);

        if ($role === UserRole::Partner) {
            Partner::create([
                'user_id' => $user->id,
                'business_name' => $validated['business_name'],
                'address' => $validated['address'],
                'phone' => $validated['phone'] ?? null,
                'status' => PartnerStatus::Pending,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($role === UserRole::Partner) {
            return redirect()
                ->route('partner.dashboard')
                ->with('success', 'Akun restoran berhasil dibuat. Menunggu persetujuan admin untuk mulai menjual.');
        }

        return redirect()
            ->route('home')
            ->with('success', 'Selamat datang di FoodRescue! Mulai selamatkan makanan hari ini.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah keluar.');
    }
}
