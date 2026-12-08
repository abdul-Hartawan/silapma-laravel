<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Services\AuthTokenService;
use App\Services\LegacyPasswordService;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class MahasiswaAuthController extends Controller
{
    public function showLogin(TurnstileService $turnstile): View
    {
        return view('auth.mahasiswa-login', [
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
            'nim' => ['required', 'string', 'max:10'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];

        $messages = [
            'nim.required' => 'NIM wajib diisi.',
            'nim.string' => 'Format NIM tidak valid.',
            'nim.max' => 'NIM maksimal terdiri dari :max karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Format kata sandi tidak valid.',
            'remember.boolean' => 'Pilihan ingat saya tidak valid.',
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
                'mahasiswa_login'
            )
        ) {
            return back()
                ->withInput($request->only('nim', 'remember'))
                ->withErrors([
                    'cf-turnstile-response' => 'Verifikasi keamanan gagal atau sudah kedaluwarsa. Silakan ulangi verifikasi.',
                ]);
        }

        $user = Mahasiswa::where('nim', $data['nim'])
            ->where('status_mhs', 'aktif')
            ->first();

        if (!$user || !$passwords->verifyAndUpgrade($user, $data['password']) || $user->kode_otp) {
            return back()
                ->withInput($request->only('nim', 'remember'))
                ->withErrors(['nim' => 'NIM atau kata sandi tidak valid.']);
        }

        // Durasi cookie remember diatur menjadi 10.080 menit pada config/auth.php.
        Auth::guard('mahasiswa')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('mahasiswa.dashboard'));
    }

    public function showRegister(TurnstileService $turnstile): View
    {
        return view('auth.mahasiswa-register', [
            'turnstileEnabled' => $turnstile->isEnabled(),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    public function register(
        Request $request,
        AuthTokenService $tokens,
        TurnstileService $turnstile
    ): RedirectResponse {
        $rules = [
            'nim' => [
                'required',
                'string',
                'max:10',
                'unique:mahasiswa,nim',
            ],
            'nama_mhs' => [
                'required',
                'string',
                'max:100',
            ],
            'jk' => [
                'required',
                'in:L,P',
            ],
            'angkatan' => [
                'required',
                'integer',
                'digits:4',
            ],
            'semester' => [
                'required',
                'integer',
                'between:1,14',
            ],
            'kelas' => [
                'required',
                'string',
                'max:10',
            ],
            'no_hp' => [
                'required',
                'string',
                'max:15',
            ],
            'alamat' => [
                'required',
                'string',
                'max:100',
            ],
            'email' => [
                'required',
                'email',
                'max:100',
                'unique:mahasiswa,email',
            ],
            'password' => [
                'required',
                'string',
                'min:6',
                'confirmed',
            ],
        ];

        if ($turnstile->isEnabled()) {
            $rules['cf-turnstile-response'] = ['required', 'string', 'max:2048'];
        }

        $data = $request->validate(
            $rules,
            [
                'nim.required' => 'NIM wajib diisi.',
                'nim.max' => 'NIM maksimal terdiri dari :max karakter.',
                'nim.unique' => 'NIM tersebut sudah terdaftar.',

                'nama_mhs.required' => 'Nama lengkap wajib diisi.',
                'nama_mhs.max' => 'Nama lengkap maksimal :max karakter.',

                'jk.required' => 'Jenis kelamin wajib dipilih.',
                'jk.in' => 'Jenis kelamin yang dipilih tidak valid.',

                'angkatan.required' => 'Angkatan wajib diisi.',
                'angkatan.integer' => 'Angkatan harus berupa angka.',
                'angkatan.digits' => 'Angkatan harus terdiri dari :digits digit.',

                'semester.required' => 'Semester wajib dipilih.',
                'semester.integer' => 'Semester harus berupa angka.',
                'semester.between' => 'Semester harus berada antara :min sampai :max.',

                'kelas.required' => 'Kelas wajib diisi.',
                'kelas.max' => 'Kelas maksimal :max karakter.',

                'no_hp.required' => 'Nomor HP wajib diisi.',
                'no_hp.max' => 'Nomor HP maksimal :max karakter.',

                'alamat.required' => 'Alamat wajib diisi.',
                'alamat.max' => 'Alamat maksimal :max karakter.',

                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.max' => 'Email maksimal :max karakter.',
                'email.unique' => 'Email tersebut sudah terdaftar.',

                'password.required' => 'Kata sandi wajib diisi.',
                'password.min' => 'Kata sandi minimal :min karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',

                'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
                'cf-turnstile-response.string' => 'Token verifikasi keamanan tidak valid.',
                'cf-turnstile-response.max' => 'Token verifikasi keamanan tidak valid.',
            ],
            [
                'nim' => 'NIM',
                'nama_mhs' => 'nama lengkap',
                'jk' => 'jenis kelamin',
                'angkatan' => 'angkatan',
                'semester' => 'semester',
                'kelas' => 'kelas',
                'no_hp' => 'nomor HP',
                'alamat' => 'alamat',
                'email' => 'Email',
                'password' => 'kata sandi',
                'password_confirmation' => 'konfirmasi kata sandi',
            ]
        );

        if (
            $turnstile->isEnabled()
            && !$turnstile->verify(
                $request->input('cf-turnstile-response'),
                $request->ip(),
                'mahasiswa_register'
            )
        ) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors([
                    'cf-turnstile-response' => 'Verifikasi keamanan gagal atau sudah kedaluwarsa. Silakan ulangi verifikasi.',
                ]);
        }

        $user = Mahasiswa::create([
            'nim' => $data['nim'],
            'nama_mhs' => $data['nama_mhs'],
            'jenis_kelamin' => $data['jk'],
            'angkatan' => $data['angkatan'],
            'semester' => $data['semester'],
            'kelas' => $data['kelas'],
            'no_hp' => $data['no_hp'],
            'alamat' => $data['alamat'],
            'status_mhs' => 'aktif',
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'verifikasi_email' => now()->toDateString(),
            'kode_otp' => null,
        ]);

        $otp = $tokens->issue($user, 'mahasiswa', 'registration');

        $this->sendOtpEmail($user, $otp, 'registration');

        session([
            'pending_registration_id' => $user->getKey(),
        ]);

        return redirect()
            ->route('mahasiswa.verify.show')
            ->with('auth_success', 'Kode OTP verifikasi telah dikirim ke email Anda. Silakan periksa kotak masuk atau folder spam.');
    }

    private function sendOtpEmail(Mahasiswa $user, string $otp, string $purpose): void
    {
        $isRegistration = $purpose === 'registration';
        $recipientEmail = $user->email;
        $recipientName = $user->nama_mhs;
        $subject = $isRegistration
            ? 'Kode Verifikasi Pendaftaran SILAPMA'
            : 'Kode Pemulihan Akun SILAPMA';
        $heading = $isRegistration ? 'Verifikasi akun mahasiswa' : 'Verifikasi reset password';
        $intro = $isRegistration
            ? 'Gunakan kode OTP berikut untuk menyelesaikan verifikasi akun SILAPMA Anda.'
            : 'Gunakan kode OTP berikut untuk melanjutkan proses pembuatan password baru.';

        defer(function () use ($recipientEmail, $recipientName, $subject, $heading, $intro, $otp): void {
            try {
                Mail::send(
                    ['html' => 'emails.otp', 'text' => 'emails.otp-text'],
                    [
                        'subject' => $subject,
                        'heading' => $heading,
                        'recipientName' => $recipientName,
                        'intro' => $intro,
                        'otp' => $otp,
                        'expiresIn' => 10,
                    ],
                    function ($message) use ($recipientEmail, $subject): void {
                        $message->to($recipientEmail)->subject($subject);
                    }
                );
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email OTP registrasi', [
                    'email' => $recipientEmail,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    public function showVerify(): View
    {
        abort_unless(session()->has('pending_registration_id'), 404);
        return view('auth.verify-otp');
    }

    public function verify(Request $request, AuthTokenService $tokens): RedirectResponse
    {
        $data = $request->validate(
            [
                'otp' => ['required', 'digits:6'],
            ],
            [
                'otp.required' => 'Kode OTP wajib diisi.',
                'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
            ]
        );

        $user = Mahasiswa::findOrFail(session('pending_registration_id'));

        if (!$tokens->consume($user, 'mahasiswa', 'registration', $data['otp'])) {
            return back()->withErrors([
                'otp' => 'Kode OTP tidak valid, sudah kedaluwarsa, atau melebihi batas percobaan.',
            ]);
        }

        $user->forceFill([
            'kode_otp' => null,
            'verifikasi_email' => now()->toDateString(),
        ])->save();

        session()->forget('pending_registration_id');

        return redirect()
            ->route('mahasiswa.login')
            ->with('auth_success', 'Akun berhasil diverifikasi. Silakan masuk menggunakan NIM dan kata sandi Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('mahasiswa')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('mahasiswa.login');
    }
}
