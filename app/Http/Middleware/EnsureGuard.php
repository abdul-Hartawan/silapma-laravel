<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGuard
{
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        $loginRoute = match ($guard) {
            'super_admin' => 'super_admin.login',
            'petugas' => 'petugas.login',
            default => 'mahasiswa.login',
        };

        if (!auth($guard)->check()) {
            return redirect()->route($loginRoute);
        }

        $user = auth($guard)->user();
        if (
            $guard === 'super_admin'
            && $user !== null
            && isset($user->is_active)
            && !$user->is_active
        ) {
            $user = auth($guard)->user();
            if (
                $user !== null
                && (
                    (isset($user->is_active) && !$user->is_active)
                    || !empty($user->deleted_at)
                )
            ) {
                auth($guard)->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route($loginRoute)
                    ->withErrors(['nip' => 'Akun Anda sedang dinonaktifkan oleh Super Admin.', 'identifier' => 'Akun Anda sedang dinonaktifkan.']);
            }
        }

        return $next($request);
    }
}
