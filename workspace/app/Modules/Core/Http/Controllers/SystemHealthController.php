<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\SystemDiagnosticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SystemHealthController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->hasRole('super_admin') || auth()->user()?->can('view_system_health'), 403);

        return view('modules.core.system-health', [
            'report' => session('system_health_report'),
        ]);
    }

    public function run(SystemDiagnosticsService $diagnostics): RedirectResponse
    {
        abort_unless(
            auth()->user()?->hasRole('super_admin')
                || (auth()->user()?->can('view_system_health') && auth()->user()?->can('test_system_connections')),
            403,
        );

        return redirect()->route('workspace.core.system-health')
            ->with('system_health_report', $diagnostics->run());
    }
}
