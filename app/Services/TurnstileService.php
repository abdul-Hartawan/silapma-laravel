<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class TurnstileService
{
  public function isEnabled(): bool
  {
    return (bool) config('services.turnstile.enabled', false)
      && filled(config('services.turnstile.site_key'))
      && filled(config('services.turnstile.secret_key'));
  }

  public function siteKey(): string
  {
    return (string) config('services.turnstile.site_key', '');
  }

  public function verify(?string $token, ?string $ip = null, ?string $expectedAction = null): bool
  {
    if (!$this->isEnabled()) {
      return true;
    }

    $token = trim((string) $token);

    // Token Turnstile wajib terisi dan panjang maksimum resmi adalah 2.048 karakter.
    if ($token === '' || strlen($token) > 2048) {
      return false;
    }

    $payload = [
      'secret' => (string) config('services.turnstile.secret_key'),
      'response' => $token,
      'idempotency_key' => (string) Str::uuid(),
    ];

    if (filled($ip)) {
      $payload['remoteip'] = $ip;
    }

    try {
      $response = Http::asForm()
        ->acceptJson()
        ->withOptions([
          'force_ip_resolve' => 'v4',
          'version' => '1.1',
          'decode_content' => true,
        ])
        ->withHeaders([
          'Accept-Encoding' => 'gzip',
          'Expect' => '',
        ])
        ->connectTimeout(4)
        ->timeout(6)
        ->retry(
          2,
          250,
          static fn(Throwable $exception): bool => $exception instanceof ConnectionException,
          false
        )
        ->post((string) config('services.turnstile.verify_url'), $payload);

      if (!$response->successful()) {
        Log::warning('Cloudflare Turnstile mengembalikan status HTTP non-2xx.', [
          'status' => $response->status(),
        ]);

        return false;
      }

      $body = $response->json();

      if (!is_array($body) || ($body['success'] ?? false) !== true) {
        Log::info('Verifikasi Cloudflare Turnstile ditolak.', [
          'error_codes' => $body['error-codes'] ?? [],
        ]);

        return false;
      }

      // Validasi action jika dikembalikan oleh Cloudflare (mencegah penyalahgunaan token lintas form).
      $returnedAction = (string) ($body['action'] ?? '');
      if ($expectedAction !== null && $returnedAction !== '' && $returnedAction !== $expectedAction) {
        Log::warning('Action Cloudflare Turnstile tidak sesuai.', [
          'expected' => $expectedAction,
          'actual' => $returnedAction,
        ]);

        return false;
      }

      return true;
    } catch (Throwable $exception) {
      Log::error('Gagal menghubungi endpoint Cloudflare Turnstile.', [
        'message' => $exception->getMessage(),
      ]);

      return false;
    }
  }
}
