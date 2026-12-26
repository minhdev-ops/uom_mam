<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\PhoneOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class PhoneOtpService
{
    public const CODE_TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public function send(User $user, string $phone): PhoneOtp
    {
        $phone = $this->normalize($phone);
        if (! preg_match('/^(0|\+84)[0-9]{9}$/', $phone)) {
            throw new DomainException('Số điện thoại không hợp lệ. Dùng số di động Việt Nam 10 số, ví dụ 0912345678.');
        }

        $key = 'phone-otp:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw new DomainException('Bạn yêu cầu mã quá nhanh. Thử lại sau '.RateLimiter::availableIn($key).' giây.');
        }
        RateLimiter::hit($key, 300);

        $code = (string) random_int(100000, 999999);

        PhoneOtp::create([
            'user_id' => $user->id,
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'created_at' => now(),
        ]);

        if (config('uom.phone_otp_log_code', true) || ! config('services.sms.driver')) {
            Log::info('[UOM OTP] Mã xác minh số điện thoại', ['user_id' => $user->id, 'phone' => $phone, 'code' => $code]);
        }

        return PhoneOtp::where('user_id', $user->id)->latest('id')->first();
    }

    public function verify(User $user, string $code): bool
    {
        $otp = PhoneOtp::where('user_id', $user->id)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if ($otp === null || $otp->expires_at->isPast()) {
            throw new DomainException('Mã xác minh đã hết hạn. Gửi lại mã mới nhé.');
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            throw new DomainException('Bạn nhập sai quá nhiều lần. Gửi lại mã mới nhé.');
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');
            throw new DomainException('Mã xác minh không đúng. Kiểm tra lại nhé.');
        }

        $otp->update(['used_at' => now()]);
        $user->forceFill(['phone_verified_at' => now()])->save();

        return true;
    }

    public function needsVerification(?User $user): bool
    {
        return config('uom.require_phone_otp')
            && $user !== null
            && $user->phone_verified_at === null;
    }

    private function normalize(string $phone): string
    {
        return preg_replace('/[\s\-\.]/', '', trim($phone));
    }
}
