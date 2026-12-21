<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use App\Modules\DocumentManagement\Application\Jobs\PurgeExpiredBundles;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('workspace:queue-work {groups}', function (string $groups): int {
    $groups = (array) config('workers.groups', []);
    $requestedGroups = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $this->argument('groups'))))));

    if ($requestedGroups === []) {
        $this->error('Sebutkan minimal satu worker group dari config/workers.php.');
        return 1;
    }

    $unknownGroups = array_values(array_diff($requestedGroups, array_keys($groups)));
    if ($unknownGroups !== []) {
        $this->error('Worker group tidak ditemukan di config/workers.php: '.implode(', ', $unknownGroups));
        return 1;
    }

    $queues = collect($requestedGroups)
        ->flatMap(fn (string $group): array => $groups[$group]['queues'] ?? [])
        ->unique()
        ->values()
        ->all();

    if ($queues === []) {
        $this->error('Worker group tidak memiliki queue.');
        return 1;
    }

    putenv('WORKSPACE_WORKER_GROUPS='.implode(',', $requestedGroups));

    return $this->call('queue:work', [
        'connection' => config('queue.default'),
        '--queue' => implode(',', $queues),
        '--tries' => (int) config('workers.max_attempts', 3),
        '--timeout' => 300,
        '--sleep' => (int) config('workers.sleep', 1),
        '--max-time' => (int) config('workers.max_time', 3600),
        '--max-jobs' => (int) config('workers.max_jobs', 100),
    ]);
})->purpose('Menjalankan worker queue sesuai config/workers.php');

Artisan::command('workspace:health-heartbeat-scheduler', function (): int {
    try {
        Cache::put('workspace:system-health:scheduler', now()->timestamp, now()->addMinutes(5));
        return 0;
    } catch (\Throwable) {
        return 1;
    }
})->purpose('Mencatat heartbeat proses scheduler Workspace');

Artisan::command('workspace:cleanup-scheduler-logs', function (): int {
    $logsPath = storage_path('logs');
    if (! File::isDirectory($logsPath)) {
        return 0;
    }

    $retentionDays = max(1, (int) config('logging.channels.daily.days', 30));
    $cutoff = now()->subDays($retentionDays)->startOfDay()->getTimestamp();
    $expiredLogs = collect(File::files($logsPath))
        ->filter(fn ($file): bool => preg_match('/^integration-sync-odoo-scheduler-\d{4}-\d{2}-\d{2}\.log$/', $file->getFilename()) === 1)
        ->filter(fn ($file): bool => $file->getMTime() < $cutoff)
        ->map(fn ($file): string => $file->getPathname())
        ->all();

    if ($expiredLogs !== []) {
        File::delete($expiredLogs);
    }

    return 0;
})->purpose('Menghapus log harian rekonsiliasi Odoo yang melewati retensi');

Schedule::command('workspace:health-heartbeat-scheduler')->everyMinute();
Schedule::command('workspace:cleanup-scheduler-logs')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('workspace:cleanup-temp-uploads')->hourly();
Schedule::command('hris:cleanup-claim-temp-uploads')->everyTenMinutes()->withoutOverlapping();
Schedule::command('integration:sync-odoo')
    //->everyMinute()
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/integration-sync-odoo-scheduler-'.now()->format('Y-m-d').'.log'))
    ->when(fn (): bool => (bool) env('ODOO_SYNC_ENABLED', false));
Schedule::job(new PurgeExpiredBundles())->hourly()->withoutOverlapping();

