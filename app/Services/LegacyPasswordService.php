<?php

namespace App\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;

class LegacyPasswordService
{
    public function verifyAndUpgrade(Authenticatable $user, string $plainPassword): bool
    {
        $stored = (string) $user->getAuthPassword();
        $valid = false;

        try {
            $valid = Hash::check($plainPassword, $stored);
        } catch (\Throwable) {
            // Legacy SILAPMA passwords are plaintext and are not valid hash strings.
        }

        if (!$valid) {
            $valid = hash_equals($stored, $plainPassword);
        }

        if ($valid && str_starts_with($stored, '$') && !Hash::needsRehash($stored)) {
            return true;
        }

        if ($valid) {
            $user->forceFill(['password' => Hash::make($plainPassword)])->save();
        }

        return $valid;
    }
}
