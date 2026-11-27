<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = Core\Models\Setting::query()->where('key', 'workspace.branding.logo_path')->whereNull('user_id')->value('value');
var_export(['logo_path' => $path, 'valid' => is_string($path) && preg_match('/^workspace-branding\/logo-[0-9A-HJKMNP-TV-Z]{26}\.(png|jpg|jpeg|webp)$/', $path), 'exists' => $path ? Illuminate\Support\Facades\Storage::disk('local')->exists($path) : false, 'files' => Illuminate\Support\Facades\Storage::disk('local')->allFiles('workspace-branding')]);
