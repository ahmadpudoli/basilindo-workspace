<?php

use App\Modules\Core\Application\Services\AnnouncementVisibility;
use App\Modules\Core\Domain\Models\Announcement;
use App\Modules\Core\Domain\Models\AnnouncementUserState;
use Core\Models\Company;
use Core\Models\Permission;
use Core\Models\Role;
use Core\Models\User;

function makeAnnouncement(array $overrides = []): Announcement
{
    return Announcement::create(array_merge([
        'title' => 'Pengumuman uji', 'body' => 'Informasi uji', 'audience_type' => 'all',
        'priority' => 'normal', 'status' => 'published', 'starts_at' => now()->subMinute(),
    ], $overrides));
}

it('shows announcements only within their published schedule', function () {
    $user = User::factory()->create();
    makeAnnouncement(['title' => 'Aktif']);
    makeAnnouncement(['title' => 'Belum mulai', 'starts_at' => now()->addHour()]);
    makeAnnouncement(['title' => 'Sudah berakhir', 'ends_at' => now()->subSecond()]);
    makeAnnouncement(['title' => 'Draft', 'status' => 'draft']);

    $items = app(AnnouncementVisibility::class)->visibleTo($user);

    expect($items->pluck('title')->all())->toBe(['Aktif']);
});

it('shows active global announcements on the launcher dashboard and links to history', function () {
    $user = User::factory()->create();
    makeAnnouncement(['title' => 'Informasi Workspace untuk semua']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Informasi Workspace untuk semua')
        ->assertSee(route('workspace.announcements.history'));
});

it('limits module announcements to the target module and hides dismissed items only for that user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $moduleAnnouncement = makeAnnouncement(['audience_type' => 'module', 'audience_value' => 'hris']);
    $globalAnnouncement = makeAnnouncement(['title' => 'Global']);
    AnnouncementUserState::create(['announcement_id' => $globalAnnouncement->id, 'user_id' => $user->id, 'read_at' => now(), 'dismissed_at' => now()]);
    $visibility = app(AnnouncementVisibility::class);

    expect($visibility->visibleTo($user, 'hris')->pluck('id')->all())->toBe([$moduleAnnouncement->id])
        ->and($visibility->visibleTo($user)->pluck('id')->all())->toBe([])
        ->and($visibility->visibleTo($otherUser)->pluck('id')->all())->toContain($globalAnnouncement->id);
});

it('limits company-targeted announcements to company members', function () {
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $company = Company::create(['name' => 'Target Company', 'code' => 'TGT-'.fake()->unique()->numerify('####'), 'entity_type' => 'company', 'classification' => 'internal', 'status' => 'active']);
    $member->companies()->attach($company);
    $announcement = makeAnnouncement(['audience_type' => 'company', 'audience_value' => (string) $company->id]);
    $visibility = app(AnnouncementVisibility::class);

    expect($visibility->visibleTo($member)->pluck('id')->all())->toContain($announcement->id)
        ->and($visibility->visibleTo($outsider)->pluck('id')->all())->not->toContain($announcement->id);
});

it('limits role-targeted announcements to users assigned that role', function () {
    $target = User::factory()->create();
    $other = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'announcement_audience_test', 'guard_name' => 'web']);
    $target->assignRole($role);
    $announcement = makeAnnouncement(['audience_type' => 'role', 'audience_value' => (string) $role->id]);
    $visibility = app(AnnouncementVisibility::class);

    expect($visibility->visibleTo($target)->pluck('id')->all())->toContain($announcement->id)
        ->and($visibility->visibleTo($other)->pluck('id')->all())->not->toContain($announcement->id);
});

it('requires announcement permissions for administration and permits authorized access', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('workspace.settings.announcements'))->assertForbidden();

    $user->givePermissionTo(Permission::firstOrCreate(['name' => 'view_announcements', 'guard_name' => 'web']));
    $this->actingAs($user)->get(route('workspace.settings.announcements'))->assertOk()->assertSee('Pengumuman');
});

it('allows a matching company member to dismiss their announcement and blocks an outsider', function () {
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $company = Company::create(['name' => 'State Company', 'code' => 'STA-'.fake()->unique()->numerify('####'), 'entity_type' => 'company', 'classification' => 'internal', 'status' => 'active']);
    $member->companies()->attach($company);
    $announcement = makeAnnouncement(['audience_type' => 'company', 'audience_value' => (string) $company->id]);

    $this->actingAs($outsider)->post(route('workspace.announcements.state', $announcement), ['action' => 'dismiss'])->assertForbidden();
    $this->actingAs($member)->post(route('workspace.announcements.state', $announcement), ['action' => 'dismiss'])->assertRedirect();

    expect(AnnouncementUserState::query()->where('announcement_id', $announcement->id)->where('user_id', $member->id)->value('dismissed_at'))->not->toBeNull();
});
