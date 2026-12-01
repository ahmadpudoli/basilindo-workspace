<?php

namespace App\Modules\Core\Application\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SystemDiagnosticsService
{
    private const HEARTBEAT_MAX_AGE_SECONDS = 180;

    public function run(): array
    {
        $checks = [
            'database' => $this->check(fn () => DB::connection()->select('select 1')),
            'redis' => $this->redis(),
            'minio' => $this->minio(),
            'workers' => $this->workers(),
            'scheduler' => $this->heartbeat('workspace:system-health:scheduler'),
        ];

        return [
            'status' => collect($checks)->every(fn (array $check) => $check['status'] === 'ready') ? 'ready' : 'attention',
            'checked_at' => now()->toIso8601String(),
            'checks' => $checks,
        ];
    }

    public static function recordWorkerHeartbeat(string $group): void
    {
        try {
            $key = "workspace:system-health:worker:{$group}";
            $lock = "{$key}:write-lock";

            if (Cache::add($lock, true, now()->addSeconds(10))) {
                Cache::put($key, now()->timestamp, now()->addMinutes(5));
            }
        } catch (Throwable) {
            // Diagnostics must never interrupt queue processing.
        }
    }

    private function redis(): array
    {
        $connection = (string) config('cache.stores.redis.connection', 'cache');
        $key = 'workspace:health-check:'.Str::ulid();
        $payload = Str::random(32);
        $attemptedWrite = false;
        $failed = false;
        $cleanupFailed = false;

        try {
            $redis = Redis::connection($connection);
            $redis->ping();
            $attemptedWrite = true;
            $redis->setex($key, 30, $payload);
            $failed = $redis->get($key) !== $payload;
        } catch (Throwable) {
            $failed = true;
        } finally {
            if ($attemptedWrite) {
                try {
                    Redis::connection($connection)->del($key);
                } catch (Throwable) {
                    $cleanupFailed = true;
                }
            }
        }

        return [
            'status' => ! $failed && ! $cleanupFailed ? 'ready' : 'failed',
            ...($cleanupFailed ? ['cleanup' => 'failed'] : []),
        ];
    }

    private function minio(): array
    {
        $disk = (string) config('filesystems.health_disk', 's3');
        $key = 'health-checks/'.Str::ulid().'.txt';
        $payload = 'workspace-health-check:'.Str::random(32);
        $attemptedUpload = false;
        $failed = false;
        $cleanupFailed = false;

        try {
            $storage = Storage::disk($disk);
            $attemptedUpload = true;
            if (! $storage->put($key, $payload, ['visibility' => 'private']) || $storage->get($key) !== $payload) {
                $failed = true;
            }
        } catch (Throwable) {
            $failed = true;
        } finally {
            if ($attemptedUpload) {
                try {
                    $cleanupFailed = ! Storage::disk($disk)->delete($key);
                } catch (Throwable) {
                    $cleanupFailed = true;
                }
            }
        }

        return [
            'status' => ! $failed && ! $cleanupFailed ? 'ready' : 'failed',
            ...($cleanupFailed ? ['cleanup' => 'failed'] : []),
        ];
    }

    private function workers(): array
    {
        $groups = (array) config('workers.groups', []);
        $checks = [];

        foreach ($groups as $group => $definition) {
            if (($definition['jobs'] ?? []) === [] || ($definition['queues'] ?? []) === []) {
                continue;
            }

            $checks[$group] = $this->heartbeat("workspace:system-health:worker:{$group}");
        }

        return [
            'status' => $checks !== [] && collect($checks)->every(fn (array $check) => $check['status'] === 'ready') ? 'ready' : 'failed',
            'groups' => $checks,
        ];
    }

    private function heartbeat(string $key): array
    {
        try {
            $timestamp = Cache::get($key);

            if (! is_numeric($timestamp)) {
                return ['status' => 'failed', 'last_seen' => null];
            }

            $lastSeen = Carbon::createFromTimestamp((int) $timestamp);
            $age = now()->diffInSeconds($lastSeen, absolute: true);

            return [
                'status' => $age <= self::HEARTBEAT_MAX_AGE_SECONDS ? 'ready' : 'failed',
                'last_seen' => $lastSeen->toIso8601String(),
            ];
        } catch (Throwable) {
            return ['status' => 'failed', 'last_seen' => null];
        }
    }

    private function check(callable $callback): array
    {
        try {
            $callback();

            return ['status' => 'ready'];
        } catch (Throwable) {
            return ['status' => 'failed'];
        }
    }
}
