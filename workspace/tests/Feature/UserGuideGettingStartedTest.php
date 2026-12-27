<?php

use Core\Models\User;

it('shows Workspace start and login links in the user guide', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('workspace.user-guide', [
        'module' => 'core',
        'group' => 'access',
        'feature' => 'start-login',
    ]));

    $response->assertOk()
        ->assertSee('Memulai Basilindo Workspace')
        ->assertSee(rtrim(config('app.url'), '/') . '/', false)
        ->assertSee(rtrim(config('app.url'), '/') . '/login', false)
        ->assertSee('Buka halaman utama')
        ->assertSee('Buka halaman login')
        ->assertSee('core-start-login.webp')
        ->assertSee('core-start-home.webp')
        ->assertSee('core-start-home-link.webp')
        ->assertSee('core-start-login-form.webp')
        ->assertSee('core-start-login-submit.webp')
        ->assertDontSee('core-start-home-hero.webp')
        ->assertSee('data-workspace-image-zoom', false);
});
