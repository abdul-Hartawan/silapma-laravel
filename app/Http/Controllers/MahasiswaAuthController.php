<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Services\AuthTokenService;
use App\Services\LegacyPasswordService;
use App\Services\TurnstileService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MahasiswaAuthController extends Controller
{
    /**
     * Penanda cadangan khusus bila kolom verifikasi_email di database bersifat NOT NULL.
     */
    private const UNVERIFIED_REG_MARKER = '999999';
    private const RESEND_COOLDOWN_SECONDS = 60;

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
        $request->merge([
            'nim' => trim((string) $request->input('nim', '')),
        ]);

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

        $userQuery = Mahasiswa::where('nim', $data['nim'])
            ->where('status_mhs', 'aktif');

        if (Schema::hasColumn('mahasiswa', 'deleted_at')) {
            $userQuery->whereNull('deleted_at');
        }

        $user = $userQuery->first();

        if (!$user || !$passwords->verifyAndUpgrade($user, $data['password'])) {
            return back()
                ->withInput($request->only('nim', 'remember'))
                ->withErrors(['nim' => 'NIM atau kata sandi tidak valid.']);
        }

        if (Schema::hasColumn('mahasiswa', 'is_active') && !$user->is_active) {
            return back()
                ->withInput($request->only('nim', 'remember'))
                ->withErrors(['nim' => 'Akun Anda sedang dinonaktifkan oleh admin. Silakan hubungi pengelola prodi.']);
        }

        // Khusus blokir akun registrasi yang belum verifikasi OTP (tidak memengaruhi fitur Lupa Password)
        if ($this->isRegistrationUnverified($user)) {
            $availableAt = now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp;
            Cache::put($this->resendCooldownCacheKey((int) $user->getKey()), $availableAt, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));

            session([
                'pending_registration_id' => $user->getKey(),
            ]);

            return back()
                ->withInput($request->only('nim', 'remember'))
                ->with(
                    'unverified_registration',
                    'Akun Anda belum diverifikasi. Silakan masukkan kode OTP yang telah dikirim ke email Anda saat registrasi terlebih dahulu.'
                );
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
        $request->merge([
            'nim' => trim((string) $request->input('nim', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $hasSoftDelete = Schema::hasColumn('mahasiswa', 'deleted_at');

        $nimUniqueRule = Rule::unique('mahasiswa', 'nim');
        $emailUniqueRule = Rule::unique('mahasiswa', 'email');
        if ($hasSoftDelete) {
            $nimUniqueRule->whereNull('deleted_at');
            $emailUniqueRule->whereNull('deleted_at');
        }

        $rules = [
            'nim' => [
                'required',
                'string',
                'max:10',
                $nimUniqueRule,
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
                $emailUniqueRule,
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

        $nim = $data['nim'];
        $email = $data['email'];
        $verifikasiNullable = $this->isMahasiswaColumnNullable('verifikasi_email');
        $otpNullable = $this->isMahasiswaColumnNullable('kode_otp');

        $payload = [
            'nim' => $nim,
            'nama_mhs' => trim($data['nama_mhs']),
            'jenis_kelamin' => $data['jk'],
            'angkatan' => (int) $data['angkatan'],
            'semester' => (int) $data['semester'],
            'kelas' => trim($data['kelas']),
            'no_hp' => trim($data['no_hp']),
            'alamat' => trim($data['alamat']),
            'status_mhs' => 'aktif',
            'email' => $email,
            'password' => Hash::make($data['password']),
            // Tandai akun baru sebagai belum verifikasi OTP registrasi
            'verifikasi_email' => $verifikasiNullable ? null : now()->toDateString(),
            'kode_otp' => $verifikasiNullable
                ? ($otpNullable ? null : '')
                : self::UNVERIFIED_REG_MARKER,
        ];

        if (Schema::hasColumn('mahasiswa', 'is_active')) {
            $payload['is_active'] = true;
        }

        $reusedId = null;

        try {
            $userId = DB::transaction(function () use ($nim, $email, $payload, $hasSoftDelete, &$reusedId): int {
                if ($hasSoftDelete) {
                    $trashedMatches = DB::table('mahasiswa')
                        ->whereNotNull('deleted_at')
                        ->where(function ($q) use ($nim, $email): void {
                            $q->where('nim', $nim)
                                ->orWhereRaw('LOWER(email) = ?', [$email]);
                        })
                        ->get();

                    foreach ($trashedMatches as $trashed) {
                        $trashedId = (int) $trashed->id_mhs;
                        try {
                            DB::table('mahasiswa')->where('id_mhs', $trashedId)->delete();
                        } catch (QueryException $e) {
                            $mysqlCode = (int) ($e->errorInfo[1] ?? 0);
                            // Jika arsip masih punya riwayat pengaduan/chat (FK 1451), timpa ulang baris tersebut
                            if ($mysqlCode === 1451 && $trashedMatches->count() === 1) {
                                $reusedId = $trashedId;
                                break;
                            }

                            throw $e;
                        }
                    }
                }

                if ($reusedId !== null) {
                    $updatePayload = $payload;
                    $updatePayload['deleted_at'] = null;
                    if (Schema::hasColumn('mahasiswa', 'remember_token')) {
                        $updatePayload['remember_token'] = null;
                    }
                    DB::table('mahasiswa')->where('id_mhs', $reusedId)->update($updatePayload);

                    return $reusedId;
                }

                return (int) DB::table('mahasiswa')->insertGetId($payload, 'id_mhs');
            });
        } catch (QueryException $e) {
            Log::error('Gagal menyimpan registrasi mahasiswa baru.', [
                'nim' => $nim,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors([
                    'nim' => 'NIM atau email masih terikat dengan arsip data layanan lama. Silakan hubungi admin prodi untuk bantuan pemulihan akun.',
                ]);
        }

        $user = Mahasiswa::findOrFail($userId);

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
        $recipientEmail = trim((string) $user->email);
        $recipientName = trim((string) $user->nama_mhs);
        $timeWib = now()->timezone('Asia/Jakarta')->format('H:i') . ' WIB';

        // Penanda waktu WIB mencegah Gmail menganggap kirim ulang sebagai duplikat/spam
        $subject = $isRegistration
            ? "Kode Verifikasi Pendaftaran SILAPMA ({$timeWib})"
            : "Kode Pemulihan Akun SILAPMA ({$timeWib})";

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
                    function ($message) use ($recipientEmail, $recipientName, $subject): void {
                        $message->to($recipientEmail, $recipientName)->subject($subject);

                        $fromAddress = (string) config('mail.from.address', '');
                        if (filled($fromAddress)) {
                            $message->replyTo(
                                $fromAddress,
                                (string) config('mail.from.name', 'SILAPMA Prodi SI UINSU')
                            );
                        }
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

    public function showVerify(): View|RedirectResponse
    {
        $pendingId = session('pending_registration_id');
        if (!$pendingId) {
            return redirect()
                ->route('mahasiswa.login')
                ->withErrors(['nim' => 'Sesi verifikasi tidak ditemukan. Silakan masuk atau daftar kembali.']);
        }

        $user = Mahasiswa::find($pendingId);
        if (!$user) {
            session()->forget('pending_registration_id');

            return redirect()
                ->route('mahasiswa.login')
                ->withErrors(['nim' => 'Data pendaftaran tidak ditemukan. Silakan daftar kembali.']);
        }

        $availableAt = (int) Cache::get($this->resendCooldownCacheKey((int) $user->getKey()), 0);
        $cooldownRemaining = max(0, $availableAt - now()->timestamp);

        return view('auth.verify-otp', [
            'maskedEmail' => $this->maskEmail((string) $user->email),
            'resendCooldown' => $cooldownRemaining,
        ]);
    }

    public function resendOtp(Request $request, AuthTokenService $tokens): RedirectResponse
    {
        $pendingId = session('pending_registration_id');
        if (!$pendingId) {
            return redirect()
                ->route('mahasiswa.login')
                ->withErrors(['nim' => 'Sesi verifikasi OTP telah berakhir. Silakan masuk kembali untuk memverifikasi akun.']);
        }

        $user = Mahasiswa::find($pendingId);
        if (!$user) {
            session()->forget('pending_registration_id');

            return redirect()
                ->route('mahasiswa.login')
                ->withErrors(['nim' => 'Data akun tidak ditemukan. Silakan daftar ulang.']);
        }

        if (!$this->isRegistrationUnverified($user)) {
            session()->forget('pending_registration_id');

            return redirect()
                ->route('mahasiswa.login')
                ->with('auth_success', 'Akun Anda sudah terverifikasi. Silakan masuk menggunakan NIM dan kata sandi Anda.');
        }

        $cacheKey = $this->resendCooldownCacheKey((int) $user->getKey());
        $availableAt = (int) Cache::get($cacheKey, 0);
        $remaining = $availableAt - now()->timestamp;

        if ($remaining > 0) {
            return back()->withErrors([
                'otp' => "Mohon tunggu {$remaining} detik sebelum meminta kode OTP baru.",
            ]);
        }

        $nextAvailableAt = now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp;
        Cache::put($cacheKey, $nextAvailableAt, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));

        $otp = $tokens->issue($user, 'mahasiswa', 'registration');
        $this->sendOtpEmail($user, $otp, 'registration');

        return redirect()
            ->route('mahasiswa.verify.show')
            ->with('auth_success', 'Kode OTP baru telah dikirim ke ' . $this->maskEmail((string) $user->email) . '. Silakan periksa kotak masuk Anda.');
    }

    public function verify(Request $request, AuthTokenService $tokens): RedirectResponse
    {
        if (!session()->has('pending_registration_id')) {
            return redirect()
                ->route('mahasiswa.login')
                ->withErrors(['nim' => 'Sesi verifikasi OTP telah berakhir. Silakan ulangi proses verifikasi.']);
        }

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

        $otpNullable = $this->isMahasiswaColumnNullable('kode_otp');

        $user->forceFill([
            'kode_otp' => $otpNullable ? null : '',
            'verifikasi_email' => now()->toDateString(),
        ])->save();

        Cache::forget($this->resendCooldownCacheKey((int) $user->getKey()));
        session()->forget('pending_registration_id');

        // Langsung login otomatis dan arahkan ke Dashboard Mahasiswa
        Auth::guard('mahasiswa')->login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('mahasiswa.dashboard')
            ->with('auth_success', 'Akun berhasil diverifikasi. Selamat datang di dashboard SILAPMA!');
    }

    private function resendCooldownCacheKey(int $userId): string
    {
        return "silapma_otp_resend_cd:mhs:{$userId}";
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', trim($email));
        if (count($parts) !== 2) {
            return $email;
        }

        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible . str_repeat('*', max(3, mb_strlen($local) - mb_strlen($visible))) . '@' . $domain;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('mahasiswa')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('mahasiswa.login');
    }

    /**
     * Mengecek apakah akun registrasi belum menyelesaikan verifikasi OTP email.
     */
    private function isRegistrationUnverified(Mahasiswa $user): bool
    {
        if ($this->isMahasiswaColumnNullable('verifikasi_email')) {
            return $user->verifikasi_email === null;
        }

        return (string) $user->kode_otp === self::UNVERIFIED_REG_MARKER;
    }

    private function isMahasiswaColumnNullable(string $column): bool
    {
        $sql = match ($column) {
            'verifikasi_email' => "SHOW COLUMNS FROM `mahasiswa` LIKE 'verifikasi_email'",
            'kode_otp' => "SHOW COLUMNS FROM `mahasiswa` LIKE 'kode_otp'",
            default => null,
        };

        if ($sql === null) {
            return false;
        }

        $col = collect(DB::select($sql))->first();

        return $col ? strtoupper((string) ($col->Null ?? 'YES')) === 'YES' : false;
    }
}
