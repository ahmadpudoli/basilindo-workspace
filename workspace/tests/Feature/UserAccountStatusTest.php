<?php

use Core\Models\User;
use Core\Models\Role;
use Core\Models\Permission;

it('prevents inactive users from logging in', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('authentication');

    $this->assertGuest();
});

it('ends an existing session after the account becomes inactive', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('authentication');

    $this->assertGuest();
});

it('keeps super admin accounts protected from changes', function () {
    $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->first();
    if (! $admin) {
        $admin = User::factory()->create(['is_system_account' => true]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');
    }

    $this->actingAs($admin)
        ->get(route('workspace.core.users.edit', $admin))
        ->assertForbidden();
});

it('archives users with soft delete and allows authorized restoration', function () {
    $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->first();
    if (! $admin) {
        $admin = User::factory()->create(['is_system_account' => true]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');
    }
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->delete(route('workspace.core.users.destroy', $user))
        ->assertRedirect();

    expect(User::query()->whereKey($user->getKey())->exists())->toBeFalse()
        ->and(User::withTrashed()->whereKey($user->getKey())->exists())->toBeTrue()
        ->and(User::withTrashed()->findOrFail($user->getKey())->trashed())->toBeTrue();

    $this->patch(route('workspace.core.users.restore', $user->getKey()))
        ->assertRedirect();

    expect(User::query()->whereKey($user->getKey())->exists())->toBeTrue();
});

it('shows the restore action to administrators on archived users', function () {
    $admin = User::factory()->create();
    $role = Role::query()->firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::query()->firstOrCreate(['name' => 'view_any_user', 'guard_name' => 'web']));
    $role->givePermissionTo(Permission::query()->firstOrCreate(['name' => 'restore_user', 'guard_name' => 'web']));
    $admin->assignRole($role);

    $archivedUser = User::factory()->create();
    $archivedUser->delete();

    $this->actingAs($admin)
        ->get(route('workspace.core.users', ['status' => 'archived']))
        ->assertOk()
        ->assertSee('Pulihkan')
        ->assertSee(route('workspace.core.users.restore', $archivedUser->getKey()), false);
});
