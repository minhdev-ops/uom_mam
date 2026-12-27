<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_pages_require_login(): void
    {
        $this->get('/ho-so')->assertRedirect('/login');
        $this->get('/cai-dat')->assertRedirect('/login');
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create(['name' => 'Tên cũ', 'username' => 'old_name']);

        $response = $this->actingAs($user)->patch('/ho-so', [
            'name' => 'Minh Nguyễn',
            'username' => 'Minh_Dev',
            'bio' => 'Thích làm sản phẩm cho sinh viên.',
        ]);

        $response->assertRedirect('/ho-so');
        $user->refresh();
        $this->assertSame('Minh Nguyễn', $user->name);
        $this->assertSame('minh_dev', $user->username);
        $this->assertSame('Thích làm sản phẩm cho sinh viên.', $user->bio);
    }

    public function test_profile_rejects_taken_username_case_insensitively(): void
    {
        User::factory()->create(['username' => 'taken_name']);
        $user = User::factory()->create(['username' => 'mine']);

        $response = $this->actingAs($user)->patch('/ho-so', [
            'name' => 'Minh',
            'username' => 'TAKEN_NAME',
            'bio' => null,
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertSame('mine', $user->fresh()->username);
    }

    public function test_user_can_toggle_email_notifications(): void
    {
        $user = User::factory()->create();
        $this->assertTrue($user->fresh()->notify_email);

        $this->actingAs($user)->patch('/cai-dat/thong-bao', ['notify_email' => '0'])->assertRedirect();
        $this->assertFalse($user->fresh()->notify_email);

        $this->actingAs($user)->patch('/cai-dat/thong-bao', ['notify_email' => '1'])->assertRedirect();
        $this->assertTrue($user->fresh()->notify_email);
    }

    public function test_user_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/cai-dat/mat-khau', [
            'current_password' => 'password',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/cai-dat/mat-khau', [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_delete_account_anonymizes_user(): void
    {
        $user = User::factory()->create(['username' => 'temp_user']);

        $this->actingAs($user)->delete('/cai-dat/tai-khoan', [
            'password' => 'password',
            'confirm_delete' => '1',
        ])->assertRedirect('/');

        $fresh = User::find($user->id);
        $this->assertNotNull($fresh);
        $this->assertSame('Người dùng đã xóa', $fresh->name);
        $this->assertNull($fresh->username);
        $this->assertNull($fresh->password);
        $this->assertFalse($fresh->notify_email);
        $this->assertStringEndsWith('@uom.invalid', $fresh->email);
        $this->assertGuest();
    }

    public function test_delete_account_requires_password_and_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/cai-dat/tai-khoan', [
            'password' => 'wrong',
            'confirm_delete' => '1',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->delete('/cai-dat/tai-khoan', [
            'password' => 'password',
        ])->assertSessionHasErrors('confirm_delete');

        $this->assertAuthenticatedAs($user);
    }
}
