<?php

namespace App\Services;

use App\Models\AuthToken;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthTokenService
{
    public function issue(Authenticatable $user, string $userType, string $purpose, int $minutes = 10): string
    {
        $plainToken = (string) random_int(100000, 999999);

        AuthToken::query()
            ->where('user_type', $userType)
            ->where('user_id', $user->getAuthIdentifier())
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        AuthToken::create([
            'user_type' => $userType,
            'user_id' => $user->getAuthIdentifier(),
            'purpose' => $purpose,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes($minutes),
            'attempts' => 0,
        ]);

        return $plainToken;
    }

    public function consume(Authenticatable $user, string $userType, string $purpose, string $plainToken): bool
    {
        return DB::transaction(function () use ($user, $userType, $purpose, $plainToken): bool {
            $token = AuthToken::query()
                ->where('user_type', $userType)
                ->where('user_id', $user->getAuthIdentifier())
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$token || $token->expires_at->isPast() || $token->attempts >= 5) {
                return false;
            }

            $matches = hash_equals($token->token_hash, hash('sha256', trim($plainToken)));
            $token->increment('attempts');

            if (!$matches) {
                return false;
            }

            $token->update(['consumed_at' => now()]);
            return true;
        });
    }
}
