<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$basePath = sys_get_temp_dir().'/region-master-seed-export';
if (! is_dir($basePath) && ! mkdir($basePath, 0775, true) && ! is_dir($basePath)) {
    throw new RuntimeException('Could not create temporary export directory.');
}

$connection = Illuminate\Support\Facades\DB::connection('core');
$exports = [
    'regions.csv' => ['table' => 'regions', 'columns' => ['code', 'parent_code', 'level', 'name', 'is_active', 'source_name', 'source_version', 'created_at', 'updated_at'], 'order' => "CASE level WHEN 'province' THEN 0 WHEN 'city' THEN 1 WHEN 'district' THEN 2 ELSE 3 END, code"],
    'aliases.csv' => ['table' => 'region_aliases', 'columns' => ['region_code', 'alias_type', 'alias_value', 'source_name', 'source_version', 'created_at', 'updated_at'], 'order' => 'region_code, alias_type, alias_value'],
    'postal_codes.csv' => ['table' => 'region_postal_codes', 'columns' => ['region_code', 'postal_code', 'source_name', 'source_version', 'is_active', 'created_at', 'updated_at'], 'order' => 'region_code, postal_code'],
];

foreach ($exports as $fileName => $settings) {
    $path = $basePath.'/'.$fileName;
    $handle = fopen($path, 'wb');
    if (! is_resource($handle)) throw new RuntimeException('Could not open seed file for writing: '.$fileName);
    fputcsv($handle, $settings['columns'], ',', '"', '');
    $count = 0;
    foreach ($connection->table($settings['table'])->select($settings['columns'])->orderByRaw($settings['order'])->cursor() as $record) {
        fputcsv($handle, array_map(static fn ($column) => $record->{$column}, $settings['columns']), ',', '"', '');
        $count++;
    }
    fclose($handle);
    echo $fileName.': '.$count.PHP_EOL;
}
