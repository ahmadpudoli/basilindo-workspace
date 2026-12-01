<?php

use Core\Models\AuditLog;
use Illuminate\Support\Facades\Route;

it('records successful mutation routes without storing request body values', function () {
    Route::middleware('web')->post('/__audit-test-action', fn () => response()->json(['saved' => true]))
        ->name('workspace.audit-test-action');

    $this->postJson('/__audit-test-action', ['secret' => 'request-secret', 'title' => 'Example'])
        ->assertOk()
        ->assertJson(['saved' => true]);

    $event = AuditLog::query()->where('route_name', 'workspace.audit-test-action')->latest('created_at')->firstOrFail();

    expect($event->action)->toBe('workspace.action_completed')
        ->and($event->metadata)->toMatchArray([
            'route_name' => 'workspace.audit-test-action',
            'response_status' => 200,
        ])
        ->and(json_encode($event->metadata))->not->toContain('request-secret');

    $event->delete();
});
