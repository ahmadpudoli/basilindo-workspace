<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Modules/Integration/Console/Commands',
        __DIR__.'/../app/Modules/DocumentManagement/Console/Commands',
        \App\Modules\HRIS\Console\Commands\ImportRegionMaster::class,
        \App\Modules\HRIS\Application\Services\CleanupClaimTemporaryUploads::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Modules\Core\Application\Services\EnforceDefaultUploadSize::class);
        $middleware->appendToGroup('web', \App\Modules\Core\Application\Services\Audit\AuditMutationMiddleware::class);
        $middleware->appendToGroup('web', \App\Modules\Core\Application\Services\EnsureAccountIsActive::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
