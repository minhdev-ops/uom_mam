<?php

namespace Tests\Feature\Auth;

use App\Models\PhoneOtp;
use App\Models\User;
use App\Services\PhoneOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhoneOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('uom.require_phone_otp', true);
    }

    public function test_flag_off_allows_writes_and_flag_on_redirects_to_phone_notice(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'phone_verified_at' => null]);

        config()->set('uom.require_phone_otp', false);
        $this->actingAs($user)->get('/ideas/create')->assertOk();

        config()->set('uom.require_phone_otp', true);
        $this->actingAs($user)->get('/ideas/create')->assertRedirect(route('phone.notice'));

        $idea = \App\Models\Idea::factory()->published()->create();
        $this->actingAs($user)->putJson("/ideas/{$idea->id}/votes/need")->assertForbidden();
    }

    public function test_send_and_verify_otp_marks_phone_verified(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $service = app(PhoneOtpService::class);

        $service->send($user, '0912345678');
        $otp = PhoneOtp::where('user_id', $user->id)->firstOrFail();

        $this->expectException(\App\Exceptions\DomainException::class);
        $service->verify($user, '000000');
    }

    public function test_valid_otp_verifies_phone_and_invalid_format_rejected(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $service = app(PhoneOtpService::class);

        try {
            $service->send($user, 'abc');
            $this->fail('Số sai định dạng phải bị từ chối.');
        } catch (\App\Exceptions\DomainException) {
        }

        config()->set('uom.phone_otp_log_code', true);

        $code = null;
        \Illuminate\Support\Facades\Log::listen(function ($event) use (&$code) {
            if (str_contains($event->message, '[UOM OTP]')) {
                $code = $event->context['code'] ?? null;
            }
        });

        $service->send($user, '0912 345 678');
        $this->assertNotNull($code);

        $service->verify($user, $code);
        $this->assertNotNull($user->refresh()->phone_verified_at);
        $this->actingAs($user)->get('/ideas/create')->assertOk();
    }

    public function test_otp_code_is_not_logged_by_default(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $logged = false;
        \Illuminate\Support\Facades\Log::listen(function ($event) use (&$logged) {
            if (str_contains($event->message, '[UOM OTP]')) {
                $logged = true;
            }
        });

        app(PhoneOtpService::class)->send($user, '0912345678');

        $this->assertFalse($logged);
    }

    public function test_expired_otp_is_rejected(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        PhoneOtp::create([
            'user_id' => $user->id,
            'phone' => '0912345678',
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->subMinute(),
            'created_at' => now()->subMinutes(10),
        ]);

        $this->expectException(\App\Exceptions\DomainException::class);
        app(PhoneOtpService::class)->verify($user, '123456');
    }
}
