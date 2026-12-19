<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_regenerates_the_session_and_redirects_to_dashboard(): void
    {
        $user = User::factory()->create();
        $this->get('/login')->assertOk();
        $before = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_invalid_credentials_are_rejected_and_repeated_attempts_are_throttled(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors(['email' => __('auth.failed')]);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['private' => 'value'])
            ->post('/logout')->assertRedirectToRoute('login')->assertSessionMissing('private');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_and_registration_is_unavailable(): void
    {
        $this->get('/dashboard')->assertRedirectToRoute('login');
        $this->get('/users')->assertRedirectToRoute('login');
        $this->post('/users')->assertRedirectToRoute('login');
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_admin_can_create_an_active_account_with_a_hashed_password(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('User Management');
        $this->post('/users', [
            'name' => '<b>Clerk</b>', 'email' => 'clerk@example.test', 'role' => 'staff',
            'password' => 'secret-for-tests', 'password_confirmation' => 'secret-for-tests',
        ])->assertRedirectToRoute('users.index');
        $user = User::whereEmail('clerk@example.test')->sole();
        $this->assertTrue($user->is_active);
        $this->assertSame('staff', $user->role);
        $this->assertTrue(Hash::check('secret-for-tests', $user->password));
        $this->get('/users?search=Clerk')->assertOk()->assertSee('<b>Clerk</b>');
    }

    public function test_admin_cannot_create_an_unknown_role_or_duplicate_email(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/users', ['role' => 'owner', 'email' => $admin->email])
            ->assertSessionHasErrors(['name', 'email', 'role', 'password']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_staff_can_view_dashboard_but_cannot_manage_users(): void
    {
        $staff = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($staff)->get('/dashboard')->assertOk()->assertSee('No data yet')
            ->assertDontSee('User Management')->assertDontSee('Suppliers');
        $this->get('/users')->assertForbidden();
        $this->post('/users')->assertForbidden();
        $this->patch("/users/$admin->id/status", ['is_active' => false])->assertForbidden();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_change_other_accounts_but_cannot_disable_self(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->actingAs($admin)->patch("/users/$admin->id/status", ['is_active' => false])->assertForbidden();
        $this->assertTrue($admin->fresh()->is_active);
        foreach ([false, true] as $active) {
            $this->patch("/users/$staff->id/status", ['is_active' => $active])->assertRedirect();
            $this->assertSame($active, $staff->fresh()->is_active);
        }
    }

    public function test_inactive_accounts_cannot_log_in_or_recover_passwords(): void
    {
        Notification::fake();
        $user = User::factory()->admin()->inactive()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_disabled_account_loses_existing_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->is_active = false;
        $user->save();
        $this->get('/dashboard')->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_password_reset_link_changes_password_only_once(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $token = $notification->token;
        config(['app.url' => 'https://stockflow.example.test']);
        $this->assertStringStartsWith('https://stockflow.example.test/reset-password/', $notification->toMail($user)->actionUrl);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'replacement-secret', 'password_confirmation' => 'replacement-secret'];
        $this->post('/reset-password', $data)->assertRedirectToRoute('login');
        $this->assertTrue(Hash::check('replacement-secret', $user->fresh()->password));
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }
}
