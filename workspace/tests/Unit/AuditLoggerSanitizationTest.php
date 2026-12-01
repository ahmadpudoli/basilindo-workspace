<?php

use App\Modules\Core\Application\Services\Audit\AuditLogger;

it('redacts sensitive values recursively from audit snapshots', function () {
    $snapshot = (new AuditLogger)->sanitizeSnapshot([
        'status' => 'approved',
        'account_number' => '1234567890',
        'metadata' => [
            'reviewer' => 'Finance',
            'private_url' => 'https://private.example/signed?token=secret',
            'nested' => ['auth_token' => 'secret-token'],
        ],
    ]);

    expect($snapshot)->toBe([
        'status' => 'approved',
        'account_number' => '[REDACTED]',
        'metadata' => [
            'reviewer' => 'Finance',
            'private_url' => '[REDACTED]',
            'nested' => ['auth_token' => '[REDACTED]'],
        ],
    ]);
});
