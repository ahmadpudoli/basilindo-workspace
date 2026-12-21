<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\Core\Notifications\Models\WebPushSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountSessionController extends Controller
{
    public function revokePushDevice(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['subscription_id' => ['required', 'integer']]);
        $deleted = WebPushSubscription::query()->where('user_id', $request->user()->getKey())->whereKey($data['subscription_id'])->delete();
        abort_unless($deleted > 0, 404);
        $audit->record('notification.push_device_revoked', $request->user(), metadata: ['revoked_count' => 1]);
        return redirect()->route('workspace.account.settings', ['section' => 'notifications'])->with('status', 'Perangkat notifikasi berhasil dicabut.');
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['session_id' => ['required', 'string', 'max:255']]);
        $this->ensureDatabaseSessions();

        if ($data['session_id'] === $request->session()->getId()) {
            throw ValidationException::withMessages(['session_id' => 'Sesi yang sedang digunakan tidak dapat dicabut dari sini.']);
        }

        $deleted = $this->sessionsQuery($request)
            ->where('id', $data['session_id'])
            ->delete();

        abort_unless($deleted > 0, 404);
        WebPushSubscription::query()
            ->where('user_id', $request->user()->getKey())
            ->where('session_id', $data['session_id'])
            ->delete();

        $audit->record('auth.session_revoked', $request->user(), metadata: [
            'revoked_count' => 1,
        ]);

        return redirect()->route('workspace.account.settings', ['section' => 'sessions'])->with('status', 'Sesi berhasil dicabut.');
    }

    public function destroyOthers(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->ensureDatabaseSessions();

        $deleted = $this->sessionsQuery($request)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        WebPushSubscription::query()
            ->where('user_id', $request->user()->getKey())
            ->where(function ($query) use ($request): void {
                $query->whereNull('session_id')->orWhere('session_id', '!=', $request->session()->getId());
            })
            ->delete();

        $audit->record('auth.other_sessions_revoked', $request->user(), metadata: [
            'revoked_count' => $deleted,
        ]);

        return redirect()->route('workspace.account.settings', ['section' => 'sessions'])->with('status', $deleted > 0
            ? "{$deleted} sesi lain berhasil dicabut."
            : 'Tidak ada sesi lain yang perlu dicabut.');
    }

    private function sessionsQuery(Request $request): \Illuminate\Database\Query\Builder
    {
        $connection = config('session.connection') ?: config('database.default');

        return DB::connection($connection)
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getKey());
    }

    private function ensureDatabaseSessions(): void
    {
        abort_unless(config('session.driver') === 'database', 503, 'Pengelolaan sesi memerlukan session driver database.');
    }
}
