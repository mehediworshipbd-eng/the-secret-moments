<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** 6-digit phone OTP: hashed, 5 min expiry, 5 tries, rate-limited. */
class OtpService
{
    public function __construct(private SmsService $sms) {}

    /** True when OTP is shown on screen instead of sent (local dev, or no SMS provider yet). */
    public function devMode(): bool
    {
        return config('shop.otp_dev_bypass') || ! $this->sms->configured();
    }

    /** @return array{ok:bool, message:string, dev_code?:string} */
    public function send(string $phone, string $purpose, ?string $ip = null): array
    {
        $key = "otp:{$phone}";
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return ['ok' => false, 'message' => 'Too many codes requested. Please try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.'];
        }
        if ($ip && RateLimiter::tooManyAttempts("otp-ip:{$ip}", 20)) {
            return ['ok' => false, 'message' => 'Too many requests from this network. Try later.'];
        }
        RateLimiter::hit($key, 15 * 60);
        if ($ip) RateLimiter::hit("otp-ip:{$ip}", 3600);

        $code = (string) random_int(100000, 999999);
        OtpCode::create([
            'phone' => $phone, 'purpose' => $purpose, 'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5), 'ip' => $ip,
        ]);

        $site = setting('site_name', 'The Secret Moments');
        if ($this->devMode()) {
            $this->sms->send($phone, "{$code} is your {$site} code.", 'otp');
            return ['ok' => true, 'message' => 'Demo mode: SMS provider not connected yet, so the code is shown here.', 'dev_code' => $code];
        }
        $this->sms->send($phone, "{$code} is your {$site} verification code. It expires in 5 minutes.", 'otp');
        return ['ok' => true, 'message' => 'We sent a 6-digit code to '.$phone.'.'];
    }

    public function verify(string $phone, string $purpose, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)->where('purpose', $purpose)->whereNull('verified_at')
            ->where('expires_at', '>', now())->latest('id')->first();
        if (! $otp || $otp->attempts >= 5) return false;
        if (! Hash::check($code, $otp->code_hash)) { $otp->increment('attempts'); return false; }
        $otp->verified_at = now();
        $otp->save();
        return true;
    }
}
