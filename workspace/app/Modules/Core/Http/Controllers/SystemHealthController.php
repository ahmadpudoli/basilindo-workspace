<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\SystemDiagnosticsService;
use App\Modules\Core\Notifications\Services\WebPushNotificationSender;
use Core\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class SystemHealthController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->hasRole('super_admin') || auth()->user()?->can('view_system_health'), 403);

        return view('modules.core.system-health', [
            'report' => session('system_health_report'),
        ]);
    }

    public function run(Request $request, SystemDiagnosticsService $diagnostics): RedirectResponse|JsonResponse
    {
        $this->authorizeDiagnostics();

        $report = $diagnostics->run();
        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('modules.core.partials.system-health-report', ['report' => $report])->render(),
            ]);
        }

        return redirect()->route('workspace.core.system-health')
            ->with('system_health_report', $report);
    }

    public function sendWebPushTest(Request $request, WebPushNotificationSender $sender): RedirectResponse|JsonResponse
    {
        $this->authorizeDiagnostics();

        $recipientEmail = 'admin@basilindo.co.id';
        $recipient = User::query()->whereRaw('LOWER(email) = ?', [$recipientEmail])->first();
        if (! $recipient) {
            $result = [
                'status' => 'skipped',
                'reason' => 'recipient_not_found',
                'recipient' => $recipientEmail,
            ];
            if ($request->expectsJson()) {
                return response()->json([
                    'html' => view('modules.core.partials.system-health-push-result', ['testResult' => $result])->render(),
                ]);
            }

            return redirect()->route('workspace.core.system-health')->with('web_push_test_result', [
                ...$result,
            ]);
        }

        try {
            $result = $sender->send(
                userId: (int) $recipient->getKey(),
                title: 'Tes notifikasi Web Push',
                message: 'Pesan test notifikasi',
                data: ['url' => route('dashboard')],
            );
        } catch (Throwable) {
            Log::channel('daily')->warning('web_push.test_failed', [
                'user_id' => (int) $recipient->getKey(),
                'status' => 'send_error',
            ]);
            $result = ['status' => 'failed', 'reason' => 'send_error'];
        }

        $testResult = [
            ...$result,
            'recipient' => $recipientEmail,
        ];
        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('modules.core.partials.system-health-push-result', ['testResult' => $testResult])->render(),
            ]);
        }

        return redirect()->route('workspace.core.system-health')->with('web_push_test_result', $testResult);
    }

    private function authorizeDiagnostics(): void
    {
        abort_unless(
            auth()->user()?->hasRole('super_admin')
                || (auth()->user()?->can('view_system_health') && auth()->user()?->can('test_system_connections')),
            403,
        );
    }
}
