<?php

namespace App\Modules\Integration\Console\Commands;

use App\Modules\Integration\Application\Jobs\RunOdooReferenceSync;
use Illuminate\Console\Command;
use Throwable;

class SyncOdooReferences extends Command
{
    protected $signature = 'integration:sync-odoo {--full : Ambil seluruh projection referensi}';
    protected $description = 'Sinkronkan referensi Odoo secara read-only ke Workspace';

    public function handle(): int
    {
        try {
            RunOdooReferenceSync::dispatch((bool) $this->option('full'));
            $this->writeTimestampedLine('Job sinkronisasi Odoo berhasil dimasukkan ke queue.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->writeTimestampedLine('Gagal memasukkan job sinkronisasi Odoo ke queue.');

            return self::FAILURE;
        }
    }

    private function writeTimestampedLine(string $message): void
    {
        $this->line('['.now()->format('Y-m-d H:i:s').'] '.$message);
    }
}
