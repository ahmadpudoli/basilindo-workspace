<?php

use Core\Models\User;

it('redirects to dashboard when the stored intended URL is the unread notification JSON endpoint', function () {
    $user = User::factory()->create();

    $this->withSession(['url.intended' => route('workspace.notifications.unread-state')])
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionMissing('url.intended');
});

it('keeps a normal intended page as the destination after login', function () {
    $user = User::factory()->create();
    $intended = route('workspace.notifications');

    $this->withSession(['url.intended' => $intended])
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($intended);
});
