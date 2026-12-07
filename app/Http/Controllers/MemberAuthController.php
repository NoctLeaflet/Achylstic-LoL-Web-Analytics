<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Sign-up (needs admin approval), login and logout of member accounts. */
class MemberAuthController extends Controller
{
    private const MAX_ATTEMPTS_PER_USER = 5;

    private const MAX_ATTEMPTS_PER_IP = 20;

    private const DECAY_SECONDS = 60;

    /** Sign-up requests per IP per hour, so the waiting list cannot be flooded. */
    private const MAX_SIGNUPS_PER_HOUR = 5;

    public function register(): View
    {
        return view('member.register');
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/^[a-z0-9_]{3,20}$/', 'unique:members,username'],
            'display_name' => ['required', 'string', 'min:2', 'max:30'],
            'password' => ['required', 'string', Password::min(8)->max(100), 'confirmed'],
        ], [
            'username.regex' => 'Username 3 sampai 20 karakter: huruf kecil, angka, dan garis bawah.',
            'username.unique' => 'Username ini sudah dipakai.',
            'password.confirmed' => 'Kedua password harus sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $key = 'member-signup|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_SIGNUPS_PER_HOUR)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak permintaan akun dari jaringan ini. Coba lagi nanti.',
            ]);
        }

        RateLimiter::hit($key, 3600);

        $member = Member::create([
            'username' => $data['username'],
            'display_name' => trim($data['display_name']),
            'password' => $data['password'],
        ]);

        return redirect()->route('member.waiting')->with('member_username', $member->username);
    }

    public function waiting(): View|RedirectResponse
    {
        if (! session()->has('member_username')) {
            return redirect()->route('member.login');
        }

        return view('member.waiting', ['username' => session('member_username')]);
    }

    public function login(): View
    {
        return view('member.login');
    }

    public function storeLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $username = Str::lower(trim($credentials['username']));
        $userKey = 'member-login|'.$username.'|'.$request->ip();
        $ipKey = 'member-login-ip|'.$request->ip();

        $this->ensureNotThrottled($userKey, self::MAX_ATTEMPTS_PER_USER);
        $this->ensureNotThrottled($ipKey, self::MAX_ATTEMPTS_PER_IP);

        $member = Member::where('username', $username)->first();

        if ($member === null || ! Hash::check($credentials['password'], $member->password)) {
            RateLimiter::hit($userKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);

            // The same message for an unknown username and a wrong password.
            throw ValidationException::withMessages(['username' => 'Username atau password salah.']);
        }

        // The password is right, so it is safe to tell this person why they cannot come in.
        if (! $member->isApproved()) {
            throw ValidationException::withMessages(['username' => match ($member->status) {
                Member::WAITING => 'Akunmu belum disetujui admin. Coba lagi nanti.',
                Member::REJECTED => 'Permintaan akunmu ditolak admin.',
                default => 'Akunmu sedang dinonaktifkan. Hubungi admin.',
            }]);
        }

        RateLimiter::clear($userKey);

        // Also covers members approved before the wallet existed.
        app(Wallet::class)->ensureStart($member);

        Auth::guard('member')->login($member);

        // A fresh session id after login prevents session fixation.
        $request->session()->regenerate();

        return redirect()->intended(route('member.profile'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function ensureNotThrottled(string $key, int $maxAttempts): void
    {
        if (! RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return;
        }

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
        ]);
    }
}
