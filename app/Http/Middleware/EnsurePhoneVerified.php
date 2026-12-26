<?php

namespace App\Http\Middleware;

use App\Services\PhoneOtpService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePhoneVerified
{
    public function __construct(private readonly PhoneOtpService $otp) {}

    /** Cờ REQUIRE_PHONE_OTP: bật thì tài khoản phải xác minh SĐT trước mọi thao tác ghi. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($this->otp->needsVerification($user) && ! $request->routeIs('phone.*', 'logout', 'verification.*')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Bạn cần xác minh số điện thoại trước khi thực hiện thao tác này.',
                    'code' => 'PHONE_VERIFICATION_REQUIRED',
                ], 403);
            }

            return redirect()->route('phone.notice')
                ->withErrors(['phone' => 'Bạn cần xác minh số điện thoại trước khi thao tác ghi.']);
        }

        return $next($request);
    }
}
