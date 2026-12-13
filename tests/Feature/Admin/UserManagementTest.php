<?php

namespace Tests\Feature\Admin;

use App\Mail\TemporaryAccountCredentials;
use App\Models\AccessGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_administrator_creates_an_account_and_sends_escaped_temporary_credentials(): void
    {
        Mail::fake();
        $admin = $this->superAdministratorWith('users.manage');
        $role = Role::create(['name' => 'professeur', 'guard_name' => 'web']);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '<script>alert(1)</script>',
            'email' => 'professeur@example.test',
            'role_ids' => [$role->id],
            'group_ids' => [],
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'professeur@example.test')->firstOrFail();
        $this->assertTrue($user->must_change_credentials);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->temporary_credentials_expires_at->isFuture());
        $this->assertTrue($user->hasDirectRole('professeur'));
        $this->assertModelExists($user);

        $temporaryPassword = null;
        Mail::assertSent(TemporaryAccountCredentials::class, function (TemporaryAccountCredentials $mail) use (&$temporaryPassword): bool {
            $content = $mail->render();

            $this->assertStringContainsString('&lt;script&gt;', $content);
            $this->assertStringNotContainsString('<script>alert(1)</script>', $content);
            $this->assertNotSame('', $mail->temporaryPassword);
            $temporaryPassword = $mail->temporaryPassword;

            return $mail->email === 'professeur@example.test';
        });

        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
    }

    public function test_administrator_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->superAdministratorWith('users.manage');

        $this->actingAs($admin)
            ->patch(route('admin.users.activation.update', $admin), ['is_active' => false])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_administrator_can_update_another_users_contact_details_and_access_assignments(): void
    {
        $admin = $this->superAdministratorWith('users.manage');
        $teacherRole = Role::create(['name' => 'professeur', 'guard_name' => 'web']);
        $secretariatRole = Role::create(['name' => 'secretariat', 'guard_name' => 'web']);
        $group = AccessGroup::create(['name' => 'Équipe pédagogique']);
        $user = User::factory()->create(['email' => 'old@example.test']);
        $user->assignRole($teacherRole);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Nouveau nom',
                'email' => 'new@example.test',
                'role_ids' => [$secretariatRole->id],
                'group_ids' => [$group->id],
            ])
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Nouveau nom', $user->name);
        $this->assertSame('new@example.test', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->hasDirectRole('secretariat'));
        $this->assertFalse($user->hasDirectRole('professeur'));
        $this->assertTrue($user->groups->contains($group));
    }

    public function test_administrator_can_resend_credentials_for_a_pending_account(): void
    {
        Mail::fake();
        $admin = $this->superAdministratorWith('users.manage');
        $user = User::factory()->create(['email' => 'pending@example.test']);
        $user->forceFill([
            'must_change_credentials' => true,
            'temporary_credentials_expires_at' => now()->subMinute(),
        ])->save();

        $this->actingAs($admin)
            ->post(route('admin.users.credentials.resend', $user))
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertTrue($user->temporary_credentials_expires_at->isFuture());

        $temporaryPassword = null;
        Mail::assertSent(TemporaryAccountCredentials::class, function (TemporaryAccountCredentials $mail) use (&$temporaryPassword): bool {
            $temporaryPassword = $mail->temporaryPassword;

            return $mail->email === 'pending@example.test';
        });
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
    }

    public function test_administrator_cannot_change_their_own_role_or_group_assignments(): void
    {
        $admin = $this->superAdministratorWith('users.manage');
        $teacherRole = Role::create(['name' => 'professeur', 'guard_name' => 'web']);

        $this->from(route('admin.users.index'))
            ->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role_ids' => [$teacherRole->id],
                'group_ids' => [],
            ])
            ->assertSessionHasErrors('role_ids');

        $this->assertTrue($admin->fresh()->hasDirectRole('super-administrateur'));
    }

    public function test_deactivated_accounts_cannot_start_a_new_session_or_continue_an_existing_one(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_management_requires_the_specific_permission(): void
    {
        $role = Role::create(['name' => 'super-administrateur', 'guard_name' => 'web']);
        $adminWithoutPermission = User::factory()->create()->assignRole($role);

        $this->actingAs($adminWithoutPermission)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    private function superAdministratorWith(string $permissionName): User
    {
        $permission = Permission::create([
            'name' => $permissionName,
            'guard_name' => 'web',
        ]);
        $role = Role::create([
            'name' => 'super-administrateur',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        return User::factory()->create()->assignRole($role);
    }
}
