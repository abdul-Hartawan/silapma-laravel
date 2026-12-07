<?php

namespace App\Http\Controllers;

use App\Models\KategoriPengaduan;
use App\Models\Petugas;
use App\Services\LegacyPasswordService;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PetugasAuthController extends Controller
{
    public function showLogin(TurnstileService $turnstile): View
    {
        return view('auth.petugas-login', [
            'turnstileEnabled' => $turnstile->isEnabled(),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    public function login(
        Request $request,
        LegacyPasswordService $passwords,
        TurnstileService $turnstile
    ): RedirectResponse {
        $rules = [
            'nip' => ['required', 'string', 'max:18'],
            'password' => ['required', 'string'],
        ];

        $messages = [
            'nip.required' => 'NIP wajib diisi.',
            'nip.string' => 'Format NIP tidak valid.',
            'nip.max' => 'NIP maksimal terdiri dari :max karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Format kata sandi tidak valid.',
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
                'petugas_login'
            )
        ) {
            return back()
                ->withInput($request->only('nip'))
                ->withErrors([
                    'cf-turnstile-response' => 'Verifikasi keamanan gagal atau sudah kedaluwarsa. Silakan ulangi verifikasi.',
                ]);
        }

        $user = Petugas::where('nip', $data['nip'])->first();

        if (!$user || !$passwords->verifyAndUpgrade($user, $data['password'])) {
            return back()
                ->withInput($request->only('nip'))
                ->withErrors(['nip' => 'NIP atau kata sandi tidak valid.']);
        }

        Auth::guard('petugas')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('petugas.dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.petugas-register', [
            'categories' => KategoriPengaduan::orderBy('id_kategori')->get(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['required', 'string', 'max:18', 'unique:petugas,nip'],
            'nama_petugas' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:50'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'no_hp' => ['required', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:100', 'unique:petugas,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        Petugas::create([
            ...$data,
            'password' => Hash::make($data['password']),
            'verifikasi_email' => now()->toDateString(),
        ]);

        return redirect()
            ->route('petugas.login')
            ->with('auth_success', 'Registrasi petugas berhasil. Silakan masuk menggunakan NIP dan kata sandi Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('petugas')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('petugas.login');
    }
}
