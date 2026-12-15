<?php

namespace App\Modules\HRIS\Application\Services;

use Core\Models\Region;
use Core\Models\RegionAlias;
use Core\Models\RegionImportBatch;
use Core\Models\RegionPostalCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class RegionMasterImporter
{
    private const SQL_SOURCE = 'wilayah_penduduk.sql';
    private const SQL_VERSION = 'Kepmendagri 300.2.2-2138 Tahun 2025 + perubahan 300.2.2-2430 Tahun 2025';
    private const XLSX_SOURCE = 'Daftar-Kode-Wilayah-dan-Kode-Pos-Seluruh-Indonesia-2024.xlsx';
    private const XLSX_VERSION = '2024 / rujukan workbook: Kepmendagri 2022 dan Permendagri 2021';

    public function import(string $sqlPath, string $workbookPath, bool $dryRun = false, ?int $userId = null): array
    {
        $sqlRows = $this->readSql($sqlPath);
        $workbook = $this->readWorkbook($workbookPath);
        $rows = $this->reconcileAndBuild($sqlRows, $workbook);

        if ($dryRun) return $this->summary($rows, 'dry_run');

        $summary = $this->summary($rows, 'completed');
        $batchId = (string) Str::ulid();
        DB::connection('core')->transaction(function () use ($rows, $summary, $batchId, $userId): void {
            RegionImportBatch::create([
                'id' => $batchId,
                'source_name' => self::SQL_SOURCE.' + '.self::XLSX_SOURCE,
                'source_version' => self::SQL_VERSION.'; '.self::XLSX_VERSION,
                'status' => 'running',
                'created_by' => $userId,
            ]);

            foreach (['province', 'city', 'district', 'village'] as $level) {
                $levelRows = array_values(array_filter($rows['regions'], fn (array $row): bool => $row['level'] === $level));
                foreach (array_chunk($levelRows, 1000) as $chunk) {
                    Region::query()->upsert($chunk, ['code'], ['parent_code', 'level', 'name', 'is_active', 'source_name', 'source_version', 'updated_at']);
                }
            }

            foreach (array_chunk($rows['aliases'], 1000) as $chunk) {
                RegionAlias::query()->upsert($chunk, ['region_code', 'alias_type', 'alias_value'], ['source_name', 'source_version', 'updated_at']);
            }
            foreach (array_chunk($rows['postal_codes'], 1000) as $chunk) {
                RegionPostalCode::query()->upsert($chunk, ['region_code', 'postal_code'], ['source_name', 'source_version', 'is_active', 'updated_at']);
            }

            RegionImportBatch::query()->whereKey($batchId)->update([
                'status' => 'completed',
                'summary' => $summary,
                'completed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return $summary + ['batch_id' => $batchId];
    }

    private function readSql(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) throw new RuntimeException('File SQL tidak ditemukan atau tidak dapat dibaca.');
        $contents = file_get_contents($path);
        if ($contents === false || ! str_contains($contents, 'INSERT INTO wilayah_penduduk')) throw new RuntimeException('Format file SQL wilayah tidak dikenali.');
        preg_match_all("/^\\('([^']*)','((?:[^']|'')*)','[^']*','[^']*','[^']*'\\)[,;]?$/m", $contents, $matches, PREG_SET_ORDER);
        $rows = [];
        foreach ($matches as $match) {
            $code = trim($match[1]);
            if ($code === '0') continue;
            $digits = str_replace('.', '', $code);
            $level = strlen($digits) === 2 ? 'province' : (strlen($digits) === 4 ? 'city' : null);
            if ($level === null) continue;
            $name = trim(str_replace("''", "'", $match[2]));
            if ($code === '96' && mb_strtolower($name) === 'papua barat oaya') $name = 'Papua Barat Daya';
            $rows[] = ['code' => $code, 'name' => $name, 'level' => $level];
        }
        if (count(array_filter($rows, fn (array $row): bool => $row['level'] === 'province')) !== 38
            || count(array_filter($rows, fn (array $row): bool => $row['level'] === 'city')) < 500) {
            throw new RuntimeException('Jumlah data SQL tidak sesuai; impor dihentikan tanpa mengubah master.');
        }
        return $rows;
    }

    private function readWorkbook(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) throw new RuntimeException('Workbook tidak ditemukan atau tidak dapat dibaca.');
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $maps = [
            'Provinsi' => ['level' => 'province', 'code_col' => 2, 'name_col' => 1, 'postal_col' => null],
            'Kabupaten Kota' => ['level' => 'city', 'code_col' => 2, 'name_col' => 1, 'postal_col' => null],
            'Kecamatan' => ['level' => 'district', 'code_col' => 2, 'name_col' => 1, 'postal_col' => null],
            'Kelurahan' => ['level' => 'village', 'code_col' => 3, 'name_col' => 2, 'postal_col' => 1],
        ];
        $rows = [];
        foreach ($maps as $sheetName => $map) {
            $reader->setLoadSheetsOnly([$sheetName]);
            $book = $reader->load($path);
            $sheet = $book->getSheetByName($sheetName);
            if (! $sheet) throw new RuntimeException("Sheet {$sheetName} tidak ditemukan.");
            $lastRow = $sheet->getHighestDataRow();
            $codeColumn = Coordinate::stringFromColumnIndex($map['code_col'] + 1);
            $nameColumn = Coordinate::stringFromColumnIndex($map['name_col'] + 1);
            $postalColumn = $map['postal_col'] === null ? null : Coordinate::stringFromColumnIndex($map['postal_col'] + 1);
            for ($i = 2; $i <= $lastRow; $i++) {
                $code = $this->cellText($sheet->getCell($codeColumn.$i)->getValue());
                $name = $this->cellText($sheet->getCell($nameColumn.$i)->getValue());
                if ($code === '' || $name === '') continue;
                $rows[$map['level']][] = [
                    'code' => $code,
                    'name' => $name,
                    'postal_code' => $postalColumn === null ? null : $this->cellText($sheet->getCell($postalColumn.$i)->getValue(), true),
                ];
            }
            $book->disconnectWorksheets();
            unset($sheet, $book);
        }
        foreach (['province' => 38, 'city' => 500, 'district' => 7000, 'village' => 80000] as $level => $minimum) {
            if (count($rows[$level] ?? []) < $minimum) throw new RuntimeException("Jumlah data {$level} tidak sesuai; impor dihentikan tanpa mengubah master.");
        }
        return $rows;
    }

    private function cellText(mixed $value, bool $postalCode = false): string
    {
        if ($value === null) return '';
        if ($postalCode && is_numeric($value)) return str_pad((string) (int) $value, 5, '0', STR_PAD_LEFT);
        if (is_float($value) && floor($value) === $value) $value = (int) $value;
        return trim((string) $value);
    }

    private function reconcileAndBuild(array $sqlRows, array $workbook): array
    {
        $sqlCurrent = [];
        foreach ($sqlRows as $row) $sqlCurrent[$row['level']][] = $row;
        $matchedWorkbookRows = ['province' => [], 'city' => []];
        $matchedSqlRows = ['province' => [], 'city' => []];
        $provinceRows = $this->matchLevel($sqlCurrent['province'], $workbook['province'], $matchedWorkbookRows['province'], $matchedSqlRows['province']);
        $cityRows = $this->matchLevel($sqlCurrent['city'], $workbook['city'], $matchedWorkbookRows['city'], $matchedSqlRows['city']);
        if (count($provinceRows) !== 38 || count($cityRows) !== count($sqlCurrent['city'])) {
            throw new RuntimeException('Rekonsiliasi provinsi/kabupaten/kota tidak lengkap; impor dihentikan.');
        }

        $regions = [];
        $aliases = [];
        $postalCodes = [];
        $now = now()->toDateTimeString();
        foreach ([...$provinceRows, ...$cityRows] as $pair) {
            $current = $pair['current'];
            $source = $pair['source'];
            $parentCode = $current['level'] === 'city' ? substr($current['code'], 0, 2) : null;
            $regions[] = $this->regionRow($current['code'], $parentCode, $current['level'], $current['name'], self::SQL_SOURCE, self::SQL_VERSION, $now);
            if (trim(mb_strtolower($current['name'])) !== trim(mb_strtolower($source['name']))) {
                $aliases[] = $this->aliasRow($current['code'], 'name', $source['name'], self::XLSX_SOURCE, self::XLSX_VERSION, $now);
            }
            if ($current['code'] !== $source['code']) {
                $aliases[] = $this->aliasRow($current['code'], 'code', $source['code'], self::XLSX_SOURCE, self::XLSX_VERSION, $now);
            }
        }
        $papuaBaratDaya = collect($provinceRows)->first(fn (array $pair): bool => $pair['current']['code'] === '96');
        if ($papuaBaratDaya) $aliases[] = $this->aliasRow('96', 'name', 'Papua Barat Oaya', self::SQL_SOURCE, self::SQL_VERSION, $now);

        $cityMappings = array_map(fn (array $pair): array => [$pair['source']['code'], $pair['current']['code']], $cityRows);
        usort($cityMappings, fn (array $a, array $b): int => strlen($b[0]) <=> strlen($a[0]));
        foreach (['district', 'village'] as $level) {
            foreach ($workbook[$level] as $source) {
                $code = $this->canonicalChildCode($source['code'], $cityMappings);
                $segments = explode('.', $code);
                $parentCode = implode('.', array_slice($segments, 0, $level === 'district' ? 2 : 3));
                $regions[] = $this->regionRow($code, $parentCode, $level, $source['name'], self::XLSX_SOURCE, self::XLSX_VERSION, $now);
                if ($code !== $source['code']) $aliases[] = $this->aliasRow($code, 'code', $source['code'], self::XLSX_SOURCE, self::XLSX_VERSION, $now);
                if ($level === 'village' && $source['postal_code'] !== '') {
                    if (! preg_match('/^\\d{5,6}$/', $source['postal_code'])) throw new RuntimeException("Kode pos tidak valid pada wilayah {$source['code']}.");
                    $postalCodes[] = ['region_code' => $code, 'postal_code' => $source['postal_code'], 'source_name' => self::XLSX_SOURCE, 'source_version' => self::XLSX_VERSION, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
                }
            }
        }

        $codes = array_column($regions, 'code');
        if (count($codes) !== count(array_unique($codes))) throw new RuntimeException('Kode canonical duplikat ditemukan setelah pemetaan; impor dihentikan.');
        $codeSet = array_fill_keys($codes, true);
        foreach ($regions as $region) {
            if ($region['parent_code'] !== null && ! isset($codeSet[$region['parent_code']])) throw new RuntimeException("Parent {$region['parent_code']} tidak ditemukan untuk {$region['code']}.");
        }

        return ['regions' => $regions, 'aliases' => $aliases, 'postal_codes' => $postalCodes];
    }

    private function matchLevel(array $currentRows, array $sourceRows, array &$matchedSource, array &$matchedCurrent): array
    {
        $pairs = [];
        foreach ($currentRows as $currentIndex => $current) {
            $candidateIndex = null;
            foreach ($sourceRows as $sourceIndex => $source) {
                if (isset($matchedSource[$sourceIndex])) continue;
                if ($source['code'] === $current['code'] && $this->normalizeName($source['name']) === $this->normalizeName($current['name'])) { $candidateIndex = $sourceIndex; break; }
            }
            if ($candidateIndex === null) {
                foreach ($sourceRows as $sourceIndex => $source) {
                    if (! isset($matchedSource[$sourceIndex]) && $source['code'] === $current['code']) { $candidateIndex = $sourceIndex; break; }
                }
            }
            if ($candidateIndex === null) {
                foreach ($sourceRows as $sourceIndex => $source) {
                    if (! isset($matchedSource[$sourceIndex]) && $this->normalizeName($source['name']) === $this->normalizeName($current['name'])) { $candidateIndex = $sourceIndex; break; }
                }
            }
            if ($candidateIndex === null) continue;
            $matchedSource[$candidateIndex] = true;
            $matchedCurrent[$currentIndex] = true;
            $pairs[] = ['current' => $current, 'source' => $sourceRows[$candidateIndex]];
        }
        return $pairs;
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = strtr($name, ['(nad)' => '', '(ntb)' => '', '(ntt)' => '', 'oaya' => 'daya', 'kep.' => 'kepulauan']);
        $name = preg_replace('/^(kabupaten|kab\\.?)[ ]*/u', '', $name) ?? $name;
        $name = preg_replace('/\\([^)]*\\)/u', '', $name) ?? $name;
        return preg_replace('/[^\\pL\\pN]/u', '', $name) ?? $name;
    }

    private function canonicalChildCode(string $code, array $cityMappings): string
    {
        foreach ($cityMappings as [$oldPrefix, $newPrefix]) {
            if ($code === $oldPrefix || str_starts_with($code, $oldPrefix.'.')) return $newPrefix.substr($code, strlen($oldPrefix));
        }
        return $code;
    }

    private function regionRow(string $code, ?string $parentCode, string $level, string $name, string $source, string $version, string $now): array
    {
        return ['code' => $code, 'parent_code' => $parentCode, 'level' => $level, 'name' => $name, 'is_active' => true, 'source_name' => $source, 'source_version' => $version, 'created_at' => $now, 'updated_at' => $now];
    }

    private function aliasRow(string $code, string $type, string $value, string $source, string $version, string $now): array
    {
        return ['region_code' => $code, 'alias_type' => $type, 'alias_value' => $value, 'source_name' => $source, 'source_version' => $version, 'created_at' => $now, 'updated_at' => $now];
    }

    private function summary(array $rows, string $status): array
    {
        $byLevel = [];
        foreach ($rows['regions'] as $row) $byLevel[$row['level']] = ($byLevel[$row['level']] ?? 0) + 1;
        return ['status' => $status, 'regions' => $byLevel, 'aliases' => count($rows['aliases']), 'postal_codes' => count($rows['postal_codes'])];
    }
}
