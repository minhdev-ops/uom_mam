<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\PhoneOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhoneVerificationController extends Controller
{
    public function __construct(private readonly PhoneOtpService $otp) {}

    public function notice(Request $request): View|RedirectResponse
    {
        if (! $this->otp->needsVerification($request->user())) {
            return redirect()->route('feed');
        }

        return view('auth.verify-phone');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']], [
            'phone.required' => 'Nhập số điện thoại để nhận mã xác minh.',
        ]);

        try {
            $this->otp->send($request->user(), $data['phone']);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['phone' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã gửi mã xác minh. Mã có hiệu lực 5 phút.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']], [
            'code.digits' => 'Mã xác minh gồm 6 chữ số.',
        ]);

        try {
            $this->otp->verify($request->user(), $data['code']);
        } catch (DomainException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()->intended(route('feed'))->with('status', 'Đã xác minh số điện thoại!');
    }
}
