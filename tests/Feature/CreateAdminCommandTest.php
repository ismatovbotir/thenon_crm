<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['crm.admin' => ['name' => 'Boss', 'email' => 'boss@thenon.uz', 'password' => 'a-long-secret-1']]);
    }

    public function test_it_creates_the_admin_with_id_one_from_env_credentials(): void
    {
        $this->artisan('crm:create-admin')->assertSuccessful();

        $admin = User::query()->findOrFail(1);
        $this->assertSame('Boss', $admin->name);
        $this->assertSame('boss@thenon.uz', $admin->email);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(password_verify('a-long-secret-1', $admin->password));
    }

    public function test_it_only_updates_the_password_when_user_one_exists(): void
    {
        User::factory()->create([
            'id' => 1,
            'name' => 'Existing',
            'email' => 'existing@thenon.uz',
            'role' => UserRole::Operator,
            'is_active' => false,
        ]);

        $this->artisan('crm:create-admin')->assertSuccessful();

        $this->assertSame(1, User::query()->count());

        $user = User::query()->findOrFail(1);
        $this->assertSame('Existing', $user->name);
        $this->assertSame('existing@thenon.uz', $user->email);
        $this->assertSame(UserRole::Operator, $user->role);
        $this->assertFalse($user->is_active);
        $this->assertTrue(password_verify('a-long-secret-1', $user->password));
    }

    public function test_it_fails_without_a_strong_password(): void
    {
        config(['crm.admin.password' => 'short']);
        $this->artisan('crm:create-admin')->assertFailed();

        config(['crm.admin.password' => null]);
        $this->artisan('crm:create-admin')->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_it_keeps_the_old_password_when_the_new_one_is_weak(): void
    {
        User::factory()->create(['id' => 1, 'password' => 'original-password-1']);
        config(['crm.admin.password' => 'short']);

        $this->artisan('crm:create-admin')->assertFailed();

        $this->assertTrue(password_verify('original-password-1', User::query()->findOrFail(1)->password));
    }

    public function test_it_fails_when_the_email_is_missing_or_taken_by_another_user(): void
    {
        User::factory()->create(['id' => 2, 'email' => 'boss@thenon.uz']);
        $this->artisan('crm:create-admin')->assertFailed();

        config(['crm.admin.email' => null]);
        $this->artisan('crm:create-admin')->assertFailed();

        $this->assertNull(User::query()->find(1));
    }
}
