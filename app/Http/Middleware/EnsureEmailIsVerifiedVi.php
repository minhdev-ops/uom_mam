<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;

class EnsureEmailIsVerifiedVi extends EnsureEmailIsVerified
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        if (! $request->user()
            || ($request->user() instanceof MustVerifyEmail && ! $request->user()->hasVerifiedEmail())) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Bạn cần xác minh email trước khi thực hiện thao tác này.'], 403)
                : Redirect::guest(URL::route($redirectToRoute ?: 'verification.notice'))->with('status', 'Hãy xác minh email để tiếp tục nhé!');
        }

        return $next($request);
    }
}
