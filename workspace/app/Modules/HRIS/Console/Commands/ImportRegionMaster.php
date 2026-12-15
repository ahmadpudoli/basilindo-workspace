<?php

namespace App\Modules\HRIS\Console\Commands;

use App\Modules\HRIS\Application\Services\RegionMasterImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportRegionMaster extends Command
{
    protected $signature = 'hris:import-region-master {--sql= : Path to wilayah_penduduk.sql} {--workbook= : Path to the 2024 regional XLSX} {--dry-run : Reconcile and validate without writing to the database}';
    protected $description = 'Import and reconcile Indonesian regional master data from the 2025 SQL extract and 2024 workbook.';

    public function handle(RegionMasterImporter $importer): int
    {
        try {
            $summary = $importer->import((string) $this->option('sql'), (string) $this->option('workbook'), (bool) $this->option('dry-run'));
            $this->info($summary['status'] === 'dry_run' ? 'Validasi rekonsiliasi berhasil; tidak ada data yang ditulis.' : 'Master wilayah berhasil diimpor.');
            foreach ($summary['regions'] as $level => $count) $this->line("- {$level}: {$count}");
            $this->line('- alias: '.($summary['aliases'] ?? 0));
            $this->line('- kode pos: '.($summary['postal_codes'] ?? 0));
            if (isset($summary['batch_id'])) $this->line('- batch: '.$summary['batch_id']);
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
