<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Core\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    public function index(Request $request, ?string $section = null): View
    {
        $section ??= 'summary';
        abort_unless(in_array($section, ['summary', 'password', 'notifications', 'sessions'], true), 404);

        $categories = config('notifications.email.preference_categories', []);
        $user = $request->user();
        $preferences = array_replace(array_fill_keys(array_keys($categories), true), (array) $user->email_notification_preferences);
        $profilePhoto = DB::table('account_profile_photos')->where('user_id', $user->getKey())->first(['object_key']);
        $companies = $user->hasRole('super_admin')
            ? Company::query()->operationalFor($user)->orderBy('name')->get(['id', 'name', 'code', 'entity_type', 'status'])
            : $user->companies()->orderBy('name')->get(['companies.id', 'companies.name', 'companies.code', 'companies.entity_type', 'companies.status']);

        $sessions = collect();
        $sessionManagementAvailable = config('session.driver') === 'database';
        if ($sessionManagementAvailable) {
            $sessionConnection = config('session.connection') ?: config('database.default');
            $sessions = DB::connection($sessionConnection)
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime', 120))->timestamp)
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
                ->map(function ($session): array {
                    $userAgent = (string) $session->user_agent;
                    $browser = match (true) {
                        str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
                        str_contains($userAgent, 'Firefox/') => 'Mozilla Firefox',
                        str_contains($userAgent, 'Chrome/') => 'Google Chrome',
                        str_contains($userAgent, 'Safari/') => 'Safari',
                        default => 'Browser tidak diketahui',
                    };
                    $platform = match (true) {
                        str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad') => 'iOS',
                        str_contains($userAgent, 'Android') => 'Android',
                        str_contains($userAgent, 'Windows') => 'Windows',
                        str_contains($userAgent, 'Mac OS') => 'macOS',
                        str_contains($userAgent, 'Linux') => 'Linux',
                        default => 'Perangkat tidak diketahui',
                    };

                    return [
                        'id' => $session->id,
                        'ip_address' => $session->ip_address,
                        'device' => $browser.' · '.$platform,
                        'last_activity' => $session->last_activity,
                    ];
                });
        }

        return view('modules.core.account-settings', [
            'section' => $section,
            'user' => $user,
            'profilePhotoUrl' => $profilePhoto ? route('workspace.account.profile-photo', ['user' => $user->getKey(), 'v' => substr(hash('sha256', $profilePhoto->object_key), 0, 16)]) : null,
            'companies' => $companies,
            'emailPreferenceCategories' => $categories,
            'emailPreferences' => $preferences,
            'sessions' => $sessions,
            'currentSessionId' => $request->session()->getId(),
            'sessionManagementAvailable' => $sessionManagementAvailable,
        ]);
    }
}
