<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_cannot_open_staff_password_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/mod/mat-khau')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get('/mod/mat-khau')->assertRedirect('/login');
    }

    public function test_staff_password_requires_strong_rules(): void
    {
        $mod = User::factory()->moderator()->create();

        foreach (['short1A', 'alllowercase123', 'Nonumbershere', 'NoDigitsatall'] as $weak) {
            $this->actingAs($mod)->patch('/mod/mat-khau', [
                'current_password' => 'password',
                'password' => $weak,
                'password_confirmation' => $weak,
            ])->assertSessionHasErrors();
        }

        $this->assertTrue(Hash::check('password', $mod->fresh()->password));
    }

    public function test_staff_can_set_strong_password_and_sessions_rotate(): void
    {
        $mod = User::factory()->moderator()->create();
        $oldToken = $mod->remember_token;

        $this->actingAs($mod)->patch('/mod/mat-khau', [
            'current_password' => 'password',
            'password' => 'StrongPass12345',
            'password_confirmation' => 'StrongPass12345',
        ])->assertSessionHasNoErrors();

        $fresh = $mod->fresh();
        $this->assertTrue(Hash::check('StrongPass12345', $fresh->password));
        $this->assertNotSame($oldToken, $fresh->remember_token);
        $this->assertNotNull($fresh->password_changed_at);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/mod/mat-khau', [
            'current_password' => 'nope',
            'password' => 'StrongPass12345',
            'password_confirmation' => 'StrongPass12345',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_stale_password_shows_banner_on_mod_queue(): void
    {
        $mod = User::factory()->moderator()->create(['password_changed_at' => null]);
        $this->actingAs($mod)->get('/mod')->assertOk()->assertSee('chưa được đổi trong 6 tháng');

        $mod->forceFill(['password_changed_at' => now()])->save();
        $this->actingAs($mod)->get('/mod')->assertOk()->assertDontSee('chưa được đổi trong 6 tháng');
    }

    public function test_artisan_command_sets_strong_staff_password(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@uom.test']);

        $this->artisan('uom:set-staff-password', ['email' => 'boss@uom.test'])
            ->expectsQuestion('Mật khẩu mới (tối thiểu 12 ký tự, có hoa/thường/số)', 'AdminStrong123')
            ->expectsQuestion('Nhập lại mật khẩu', 'AdminStrong123')
            ->assertExitCode(0);

        $this->assertTrue(Hash::check('AdminStrong123', $admin->fresh()->password));
    }

    public function test_artisan_command_rejects_member_account(): void
    {
        User::factory()->create(['email' => 'plain@uom.test']);

        $this->artisan('uom:set-staff-password', ['email' => 'plain@uom.test'])->assertExitCode(1);
    }
}
