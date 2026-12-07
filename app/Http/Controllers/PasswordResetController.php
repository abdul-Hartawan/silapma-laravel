<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Services\AuthTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;


class PasswordResetController extends Controller
{
    public function showRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request, AuthTokenService $tokens): RedirectResponse
    {
        $data = $request->validate(
            [
                'nim' => ['required', 'string', 'max:10'],
                'email' => ['required', 'email', 'max:100'],
            ],
            [
                'nim.required' => 'NIM wajib diisi.',
                'nim.string' => 'Format NIM tidak valid.',
                'nim.max' => 'NIM maksimal terdiri dari :max karakter.',
                'email.required' => 'Alamat email wajib diisi.',
                'email.email' => 'Format alamat email tidak valid.',
                'email.max' => 'Alamat email maksimal terdiri dari :max karakter.',
            ]
        );

        $user = Mahasiswa::where('nim', $data['nim'])
            ->where('email', $data['email'])
            ->where('status_mhs', 'aktif')
            ->first();

        if (!$user) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Data mahasiswa dengan NIM dan email tersebut tidak ditemukan atau tidak aktif.']);
        }

        $otp = $tokens->issue($user, 'mahasiswa', 'password_reset');

        $recipientEmail = $user->email;
        $recipientName = $user->nama_mhs;

        defer(function () use ($recipientEmail, $recipientName, $otp): void {
            try {
                Mail::send('emails.otp', [
                    'subject' => 'Reset Password SILAPMA',
                    'heading' => 'Verifikasi reset password',
                    'recipientName' => $recipientName,
                    'intro' => 'Gunakan kode OTP berikut untuk melanjutkan proses pembuatan password baru.',
                    'otp' => $otp,
                    'expiresIn' => 10,
                ], function ($message) use ($recipientEmail): void {
                    $message->to($recipientEmail)->subject('Reset Password SILAPMA');
                });
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email OTP reset password', [
                    'email' => $recipientEmail,
                    'error' => $e->getMessage(),
                ]);
            }
        });

        session([
            'pending_password_reset_id' => $user->getKey(),
            'password_reset_otp_verified' => false,
        ]);

        return redirect()
            ->route('mahasiswa.password.reset.verify.show')
            ->with('auth_success', 'Kode OTP untuk reset kata sandi telah dikirim ke email Anda. Silakan periksa kotak masuk atau folder spam.');
    }

    public function showVerify(): View
    {
        abort_unless(session()->has('pending_password_reset_id'), 404);
        return view('auth.reset-password');
    }

    public function verifyOtp(Request $request, AuthTokenService $tokens): RedirectResponse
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

        $user = Mahasiswa::findOrFail(session('pending_password_reset_id'));

        if (!$tokens->consume($user, 'mahasiswa', 'password_reset', $data['otp'])) {
            return back()->withErrors([
                'otp' => 'Kode OTP tidak valid, sudah kedaluwarsa, atau melebihi batas percobaan.',
            ]);
        }

        session(['password_reset_otp_verified' => true]);

        return redirect()
            ->route('mahasiswa.password.reset.new.show')
            ->with('auth_success', 'Kode OTP berhasil diverifikasi. Silakan buat kata sandi baru Anda.');
    }

    public function showNewPassword(): View
    {
        abort_unless(
            session()->has('pending_password_reset_id')
                && session('password_reset_otp_verified') === true,
            404
        );

        return view('auth.new-password');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        abort_unless(
            session()->has('pending_password_reset_id')
                && session('password_reset_otp_verified') === true,
            403
        );

        $data = $request->validate(
            [
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ],
            [
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.string' => 'Format kata sandi baru tidak valid.',
                'password.min' => 'Kata sandi baru minimal terdiri dari :min karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]
        );

        $user = Mahasiswa::findOrFail(session('pending_password_reset_id'));
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'kode_otp' => null,
        ])->save();

        session()->forget([
            'pending_password_reset_id',
            'password_reset_otp_verified',
        ]);

        return redirect()
            ->route('mahasiswa.login')
            ->with('auth_success', 'Kata sandi berhasil diubah. Silakan masuk menggunakan kata sandi baru Anda.');
    }
}
