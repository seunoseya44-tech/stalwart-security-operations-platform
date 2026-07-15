<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'portal' => ['required', 'in:super_admin,admin,staff'],
        ]);

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The provided credentials do not match our records.'])->onlyInput('email');
        }

        $user = $request->user();

        if ($user->status !== 'active') {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'This account is not active. Contact the Super Admin.',
            ]);
        }

        if (! $this->canAccessPortal($user->role, $data['portal'])) {
            Auth::logout();

            throw ValidationException::withMessages([
                'portal' => 'This account is not authorised for the selected portal.',
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('staff.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function canAccessPortal(string $role, string $portal): bool
    {
        return match ($portal) {
            'super_admin' => $role === 'super_admin',
            'admin' => in_array($role, ['super_admin', 'admin'], true),
            'staff' => in_array($role, ['super_admin', 'admin', 'staff'], true),
        };
    }
}
