<?php

namespace Tests\Feature;

use App\Livewire\Admin\AuthSettings;
use App\Livewire\Admin\UserList;
use App\Livewire\Auth\InitialSetup;
use App\Livewire\Auth\Login;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function googleProfile(string $email, string $subject): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token']),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => $subject, 'email' => $email, 'email_verified' => true,
            ]),
        ]);
    }

    public function test_a_change_of_google_email_preserves_the_original_account_and_role(): void
    {
        $child = User::factory()->create(['is_child' => true, 'google_id' => 'child-id']);
        Setting::set('auth_mode', 'google');
        $this->googleProfile('updated@example.test', 'child-id');
        $this->withSession(['google_oauth_state' => 'state'])
            ->get('/auth/google/callback?state=state&code=code')->assertRedirect('/');
        $this->assertAuthenticatedAs($child);
        $this->assertDatabaseCount('users', 1);
        $this->get('/economy')->assertForbidden();
    }

    public function test_google_setup_saves_credentials_only_after_verification(): void
    {
        Livewire::test(InitialSetup::class)
            ->call('selectType', 'google')
            ->set('clientId', 'test-client')
            ->set('clientSecret', 'test-secret')
            ->call('verifyGoogle')->assertRedirect(route('auth.google.redirect'));
        $this->assertNull(Setting::get('google_client_secret'));
        $this->get(route('auth.google.redirect'))->assertRedirectContains('accounts.google.com');
        $this->googleProfile('owner@example.test', 'owner');
        $this->get(route('auth.google.callback', ['state' => session('google_oauth_state'), 'code' => 'code']))
            ->assertRedirect('/');
        $this->assertSame('test-secret', Setting::get('google_client_secret'));
        $this->assertTrue(auth()->user()->isAdmin());
        $this->assertFalse(session()->has('google_setup'));
    }

    public function test_google_sign_in_cannot_replace_a_linked_account(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'google_id' => 'original']);
        Setting::set('auth_mode', 'google');
        $this->googleProfile($user->email, 'different');
        $this->withSession(['google_oauth_state' => 'state'])
            ->get('/auth/google/callback?state=state&code=code')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame('original', $user->fresh()->google_id);
    }

    public function test_a_household_without_an_admin_is_not_a_new_install(): void
    {
        User::factory()->create(['is_admin' => false]);
        Setting::set('auth_mode', 'google');
        $this->googleProfile('visitor@example.test', 'visitor');
        $this->withSession(['google_oauth_state' => 'state'])
            ->get('/auth/google/callback?state=state&code=code')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_removing_a_member_also_revokes_their_invitation(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['email' => 'member@example.test']);
        Setting::set('google_allowed_emails', 'other@example.test, MEMBER@example.test');
        Livewire::actingAs($admin)->test(UserList::class)->call('deleteUser', $member->id);
        $this->assertSame('other@example.test', Setting::get('google_allowed_emails'));
    }

    public function test_google_only_administrator_cannot_accidentally_disable_their_login(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'password' => null, 'google_id' => 'owner']);
        Setting::set('auth_mode', 'google');
        Livewire::actingAs($admin)->test(AuthSettings::class)
            ->set('authMode', 'manual')->call('save')->assertHasErrors('authMode');
        $this->assertSame('google', Setting::get('auth_mode'));
    }

    public function test_password_is_cleared_after_invalid_login(): void
    {
        User::factory()->create();
        Livewire::test(Login::class)->set('email', 'example@example.test')
            ->set('password', 'wrong-password')->call('login')
            ->assertHasErrors('email')->assertSet('password', '');
    }
}
