<?php

namespace App\Services\Auth;

use App\Models\OtpVerification;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    /**
     * Issue a single-use, time-bound hashed OTP for a phone and purpose.
     */
    public function issue(string $phone, string $purpose): string
    {
        $code = (string) random_int(100000, 999999);

        OtpVerification::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        return $code;
    }

    /**
     * Verify and consume a single-use OTP. Returns true if valid, false otherwise.
     */
    public function verify(string $phone, string $purpose, string $code): bool
    {
        $record = OtpVerification::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->latest('id')
            ->first();

        if (! $record) {
            return false;
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            return false;
        }

        $record->update(['verified_at' => now()]);

        return true;
    }
}
