<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SEED_BATCH_ID = '01JFRG2V5AQ5D88Q4KYW9SHKVC';

    private const SEED_SHA256 = '312FAC3010627DAB8D1831A406F3BF3A1DB00E4647175D9D996D51C6ECB5F078';

    public function up(): void
    {
        $seedPath = base_path('database/region-master-seed.zip.b64');
        if (! is_file($seedPath) || ! is_readable($seedPath)) {
            throw new RuntimeException('Region master seed bundle is missing from the application release.');
        }

        $encoded = preg_replace('/\s+/', '', (string) file_get_contents($seedPath));
        $encoded = (string) $encoded;
        if (str_ends_with($encoded, 'SEED_END')) $encoded = substr($encoded, 0, -strlen('SEED_END'));
        $bundle = base64_decode((string) $encoded, true);
        if (! is_string($bundle)) throw new RuntimeException('Region master seed bundle is not valid base64 data.');
        if (! hash_equals(self::SEED_SHA256, strtoupper(hash('sha256', $bundle)))) throw new RuntimeException('Region master seed bundle checksum does not match.');

        $temporaryZip = tempnam(sys_get_temp_dir(), 'region-seed-');
        if (! is_string($temporaryZip) || file_put_contents($temporaryZip, $bundle) !== strlen($bundle)) {
            throw new RuntimeException('Unable to unpack the region master seed bundle.');
        }

        $archive = new \ZipArchive();
        if ($archive->open($temporaryZip) !== true) {
            @unlink($temporaryZip);
            throw new RuntimeException('Unable to read the region master seed archive.');
        }

        try {
            DB::connection('core')->transaction(function () use ($archive): void {
                $regions = $this->importCsv($archive, 'regions.csv', 'regions', [
                    'code', 'parent_code', 'level', 'name', 'is_active', 'source_name', 'source_version', 'created_at', 'updated_at',
                ]);
                $aliases = $this->importCsv($archive, 'aliases.csv', 'region_aliases', [
                    'region_code', 'alias_type', 'alias_value', 'source_name', 'source_version', 'created_at', 'updated_at',
                ]);
                $postalCodes = $this->importCsv($archive, 'postal_codes.csv', 'region_postal_codes', [
                    'region_code', 'postal_code', 'source_name', 'source_version', 'is_active', 'created_at', 'updated_at',
                ]);

                $completedAt = now();
                DB::connection('core')->table('region_import_batches')->insertOrIgnore([
                    'id' => self::SEED_BATCH_ID,
                    'source_name' => 'wilayah_penduduk.sql + Daftar-Kode-Wilayah-dan-Kode-Pos-Seluruh-Indonesia-2024.xlsx',
                    'source_version' => 'SQL 2025 untuk provinsi/kabupaten; workbook 2024 untuk kecamatan/desa/kode pos; rekonsiliasi 2026-12-15',
                    'status' => 'completed',
                    'summary' => json_encode(['regions' => $regions, 'aliases' => $aliases, 'postal_codes' => $postalCodes, 'method' => 'data migration'], JSON_THROW_ON_ERROR),
                    'created_by' => null,
                    'completed_at' => $completedAt,
                    'created_at' => $completedAt,
                    'updated_at' => $completedAt,
                ]);
            });
        } finally {
            $archive->close();
            @unlink($temporaryZip);
        }
    }

    /** @param list<string> $expectedColumns */
    private function importCsv(\ZipArchive $archive, string $fileName, string $table, array $expectedColumns): int
    {
        $stream = $archive->getStream($fileName);
        if (! is_resource($stream)) throw new RuntimeException("Region master seed file {$fileName} is missing.");

        try {
            $header = fgetcsv($stream, null, ',', '"', '');
            if ($header !== $expectedColumns) throw new RuntimeException("Region master seed file {$fileName} has an unexpected format.");

            $inserted = 0;
            $chunk = [];
            while (($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
                if ($values === [null]) continue;
                if (count($values) !== count($expectedColumns)) throw new RuntimeException("Region master seed file {$fileName} contains an invalid row.");

                $row = array_combine($expectedColumns, $values);
                foreach (['is_active'] as $booleanColumn) {
                    if (array_key_exists($booleanColumn, $row)) $row[$booleanColumn] = in_array(strtolower((string) $row[$booleanColumn]), ['1', 't', 'true', 'yes', 'on'], true);
                }
                if ($table === 'regions' && ($row['parent_code'] ?? '') === '') $row['parent_code'] = null;
                $chunk[] = $row;

                if (count($chunk) >= 500) {
                    DB::connection('core')->table($table)->insertOrIgnore($chunk);
                    $inserted += count($chunk);
                    $chunk = [];
                }
            }

            if ($chunk !== []) {
                DB::connection('core')->table($table)->insertOrIgnore($chunk);
                $inserted += count($chunk);
            }

            return $inserted;
        } finally {
            fclose($stream);
        }
    }

    public function down(): void
    {
        // Seed rows remain to protect addresses and manual changes that may now reference them.
    }
};
