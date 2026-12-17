<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect($this->redirectPathFor(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $credentials['username'])->first();

        if (! $user || ! $user->is_active) {
            AuditLogger::log(null, 'auth.login_failed', 'user', $credentials['username'], [
                'reason' => $user ? 'account_inactive' : 'invalid_credentials',
            ]);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau kata sandi tidak valid, atau akun nonaktif.']);
        }

        if (! Auth::attempt(['username' => $credentials['username'], 'password' => $credentials['password']])) {
            AuditLogger::log($user, 'auth.login_failed', 'user', $user->username, [
                'reason' => 'invalid_password',
            ]);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau kata sandi tidak valid.']);
        }

        $request->session()->regenerate();

        AuditLogger::log(Auth::user(), 'auth.login', 'user', Auth::user()->username, [
            'role' => Auth::user()->role,
        ]);

        return redirect()->intended($this->redirectPathFor(Auth::user()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            AuditLogger::log($user, 'auth.logout', 'user', $user->username, [
                'role' => $user->role,
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }

    private function redirectPathFor(User $user): string
    {
        return match ($user->role) {
            'kasir' => route('cashier.index'),
            'barista' => route('barista.index'),
            'pemilik' => route('owner.index'),
            default => route('home'),
        };
    }
}
