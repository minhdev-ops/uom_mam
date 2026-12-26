<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_without_config_shows_friendly_error(): void
    {
        config()->set('services.google.client_id', null);

        $this->get('/auth/google')->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }

    public function test_google_callback_creates_member_and_logs_in(): void
    {
        config()->set('services.google.client_id', 'test-client');

        $googleUser = Mockery::mock();
        $googleUser->shouldReceive('getId')->andReturn('google-123');
        $googleUser->shouldReceive('getEmail')->andReturn('new.user@gmail.com');
        $googleUser->shouldReceive('getName')->andReturn('Người Dùng Google');

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect(route('feed'));

        $user = User::where('email', 'new.user@gmail.com')->firstOrFail();
        $this->assertSame('google-123', $user->google_id);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_callback_links_existing_email_account(): void
    {
        config()->set('services.google.client_id', 'test-client');
        $existing = User::factory()->create(['email' => 'existing@gmail.com']);

        $googleUser = Mockery::mock();
        $googleUser->shouldReceive('getId')->andReturn('google-999');
        $googleUser->shouldReceive('getEmail')->andReturn('existing@gmail.com');
        $googleUser->shouldReceive('getName')->andReturn('Existing');

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect(route('feed'));

        $this->assertSame('google-999', $existing->refresh()->google_id);
        $this->assertSame(1, User::where('email', 'existing@gmail.com')->count());
    }
}
