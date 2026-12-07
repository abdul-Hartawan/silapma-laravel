<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminAuditService;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SuperAdminAuthController extends Controller
{
    public function __construct(
        private readonly SuperAdminAuditService $audit
    ) {}

    public function showLogin(TurnstileService $turnstile): View|RedirectResponse
    {
        if (Auth::guard('super_admin')->check()) {
            return redirect()->route('super_admin.dashboard');
        }

        $viewName = match (true) {
            view()->exists('super-admin.auth.login') => 'super-admin.auth.login',
            view()->exists('super-admin.login') => 'super-admin.login',
            default => 'auth.super-admin-login',
        };

        return view($viewName, [
            'turnstileEnabled' => $turnstile->isEnabled(),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    public function login(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $rules = [
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];

        $messages = [
            'identifier.required' => 'Email atau NIP wajib diisi.',
            'identifier.string' => 'Format email atau NIP tidak valid.',
            'identifier.max' => 'Email atau NIP maksimal terdiri dari :max karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Format kata sandi tidak valid.',
            'remember.boolean' => 'Pilihan ingat sesi tidak valid.',
            'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
            'cf-turnstile-response.string' => 'Token verifikasi keamanan tidak valid.',
            'cf-turnstile-response.max' => 'Token verifikasi keamanan tidak valid.',
        ];

        if ($turnstile->isEnabled()) {
            $rules['cf-turnstile-response'] = ['required', 'string', 'max:2048'];
        }

        $data = $request->validate($rules, $messages);

        if (
            $turnstile->isEnabled()
            && !$turnstile->verify(
                $request->input('cf-turnstile-response'),
                $request->ip(),
                'super_admin_login'
            )
        ) {
            return back()
                ->withInput($request->only('identifier', 'remember'))
                ->withErrors([
                    'cf-turnstile-response' => 'Verifikasi keamanan gagal atau sudah kedaluwarsa. Silakan ulangi verifikasi.',
                ]);
        }

        $identifier = trim($data['identifier']);
        $table = (new SuperAdmin())->getTable();
        $hasNip = Schema::hasColumn($table, 'nip');

        $user = SuperAdmin::query()
            ->where(function ($query) use ($identifier, $hasNip): void {
                $query->whereRaw('LOWER(email) = ?', [mb_strtolower($identifier, 'UTF-8')]);
                if ($hasNip) {
                    $query->orWhere('nip', $identifier);
                }
            })
            ->first();

        if (!$user || !Hash::check($data['password'], (string) $user->password)) {
            return back()
                ->withInput($request->only('identifier', 'remember'))
                ->withErrors([
                    'identifier' => 'Email/NIP atau kata sandi tidak valid.',
                ]);
        }

        if ($user->getAttribute('is_active') !== null && !$user->is_active) {
            return back()
                ->withInput($request->only('identifier', 'remember'))
                ->withErrors([
                    'identifier' => 'Akun Super Admin Anda sedang dinonaktifkan. Hubungi pengelola sistem.',
                ]);
        }

        Auth::guard('super_admin')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if (Schema::hasColumn($table, 'last_login_at')) {
            $user->forceFill(['last_login_at' => now()])->save();
        }

        $this->audit->record($user, 'super_admin.login', $table, (int) $user->getKey(), [
            'note' => 'Masuk ke Portal Super Admin',
        ]);

        $fallbackUrl = Route::has('super_admin.dashboard')
            ? route('super_admin.dashboard')
            : url('/super-admin/dashboard');

        return redirect()->intended($fallbackUrl);
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var SuperAdmin|null $user */
        $user = Auth::guard('super_admin')->user();

        if ($user !== null) {
            $this->audit->record($user, 'super_admin.logout', $user->getTable(), (int) $user->getKey(), [
                'note' => 'Keluar dari Portal Super Admin',
            ]);
        }

        Auth::guard('super_admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('super_admin.login')
            ->with('status', 'Anda berhasil keluar dari Portal Super Admin.');
    }
}
