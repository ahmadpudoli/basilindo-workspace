<?php

namespace App\Modules\Core\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\Core\Notifications\Models\WebPushSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], [
            'email' => 'email',
            'password' => 'kata sandi',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $audit->record('auth.login_failed', null, null, ['reason' => 'invalid_credentials']);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['authentication' => 'Email atau kata sandi tidak ditemukan.']);
        }

        $request->session()->regenerate();
        $audit->record('auth.login_succeeded', $request->user());

        $intendedUrl = $request->session()->get('url.intended');
        $intendedPath = is_string($intendedUrl) ? parse_url($intendedUrl, PHP_URL_PATH) : null;
        $nonPagePaths = [
            parse_url(route('workspace.notifications.unread-state'), PHP_URL_PATH),
            parse_url(route('workspace.push.config'), PHP_URL_PATH),
        ];

        if (is_string($intendedPath) && in_array($intendedPath, $nonPagePaths, true)) {
            $request->session()->forget('url.intended');

            return redirect()->route('dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $audit->record('auth.logout', $request->user());
        $removedPushSubscriptions = WebPushSubscription::query()
            ->where('user_id', $request->user()->getKey())
            ->where('session_id', $request->session()->getId())
            ->delete();
        Log::channel('daily')->info('web_push.logout_subscription_cleanup', [
            'user_id' => $request->user()->getKey(),
            'status' => 'completed',
            'deleted_count' => $removedPushSubscriptions,
        ]);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
