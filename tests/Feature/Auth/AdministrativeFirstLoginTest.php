<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdministrativeFirstLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrative_user_signs_in_with_email_and_must_replace_the_temporary_password(): void
    {
        $role = Role::create(['name' => 'secretariat', 'guard_name' => 'web']);
        $user = User::factory()->create([
            'email' => 'secretariat@example.test',
            'password' => 'Temporary-Password-123!',
            'email_verified_at' => null,
        ]);
        $user->assignRole($role);
        $user->forceFill([
            'must_change_credentials' => true,
            'temporary_credentials_expires_at' => now()->addDay(),
        ])->save();

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'Temporary-Password-123!',
        ])->assertRedirect(route('account.first-login.edit'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('account.first-login.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/FirstLogin'));

        $response = $this->put(route('account.first-login.update'), [
            'password' => 'Personal-Password-456!',
            'password_confirmation' => 'Personal-Password-456!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $user->refresh();
        $this->assertTrue(Hash::check('Personal-Password-456!', $user->password));
        $this->assertFalse($user->must_change_credentials);
        $this->assertNull($user->temporary_credentials_expires_at);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_expired_administrative_credentials_cannot_authenticate(): void
    {
        $role = Role::create(['name' => 'secretariat', 'guard_name' => 'web']);
        $user = User::factory()->create([
            'email' => 'expired@example.test',
            'password' => 'Temporary-Password-123!',
        ]);
        $user->assignRole($role);
        $user->forceFill([
            'must_change_credentials' => true,
            'temporary_credentials_expires_at' => now()->subMinute(),
        ])->save();

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'Temporary-Password-123!',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }
}
