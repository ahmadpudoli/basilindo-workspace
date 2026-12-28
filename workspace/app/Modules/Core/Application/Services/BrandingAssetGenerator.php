<?php

namespace App\Modules\Core\Application\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BrandingAssetGenerator
{
    /** @var array<string, int> */
    private const VARIANTS = [
        'navbar' => 128,
        'app' => 512,
        'favicon' => 64,
        'favicon-32' => 32,
        'apple-touch' => 180,
        'pwa-192' => 192,
        'pwa-512' => 512,
        'loading' => 96,
    ];

    /** @var array<string, array{int, int}> */
    private const IOS_SPLASH_VARIANTS = [
        'ios-splash-phone-portrait' => [1290, 2796],
        'ios-splash-phone-landscape' => [2796, 1290],
        'ios-splash-tablet-portrait' => [2048, 2732],
        'ios-splash-tablet-landscape' => [2732, 2048],
    ];

    /** @return list<string> */
    public function generate(UploadedFile $file, string $originalPath): array
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            throw new RuntimeException('Layanan pemrosesan gambar belum tersedia di server.');
        }

        $imageInfo = @getimagesize($file->getRealPath());
        if (! is_array($imageInfo) || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] * $imageInfo[1] > 16_000_000) {
            throw new RuntimeException('Dimensi logo tidak valid atau terlalu besar. Gunakan gambar dengan maksimal 16 megapiksel.');
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source instanceof \GdImage) {
            throw new RuntimeException('Logo tidak dapat diproses. Simpan ulang gambar sebagai PNG, JPEG, atau WebP lalu coba lagi.');
        }

        $disk = Storage::disk('local');
        $written = [];
        try {
            $directory = dirname($originalPath);
            $disk->makeDirectory($directory);
            foreach (self::VARIANTS as $variant => $size) {
                $canvas = imagecreatetruecolor($size, $size);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefill($canvas, 0, 0, $transparent);

                $safeRatio = $variant === 'pwa-512' ? 0.72 : 0.82;
                $scale = min(($size * $safeRatio) / imagesx($source), ($size * $safeRatio) / imagesy($source));
                $width = max(1, (int) round(imagesx($source) * $scale));
                $height = max(1, (int) round(imagesy($source) * $scale));
                imagealphablending($canvas, true);
                imagecopyresampled($canvas, $source, (int) (($size - $width) / 2), (int) (($size - $height) / 2), 0, 0, $width, $height, imagesx($source), imagesy($source));

                ob_start();
                $success = imagepng($canvas, null, 7);
                $contents = ob_get_clean();
                imagedestroy($canvas);
                if (! $success || ! is_string($contents) || ! $disk->put($this->variantPath($originalPath, $variant), $contents)) {
                    throw new RuntimeException('Gagal membuat salah satu varian logo.');
                }
                $written[] = $this->variantPath($originalPath, $variant);
            }

            foreach (self::IOS_SPLASH_VARIANTS as $variant => [$canvasWidth, $canvasHeight]) {
                $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);
                if (! $canvas instanceof \GdImage) throw new RuntimeException('Gagal menyiapkan kanvas launch screen iOS.');
                $background = imagecolorallocate($canvas, 245, 247, 250);
                imagefill($canvas, 0, 0, $background);

                $maxWidth = max(1, (int) round($canvasWidth * 0.38));
                $maxHeight = max(1, (int) round($canvasHeight * 0.16));
                $scale = min($maxWidth / imagesx($source), $maxHeight / imagesy($source));
                $width = max(1, (int) round(imagesx($source) * $scale));
                $height = max(1, (int) round(imagesy($source) * $scale));
                imagealphablending($canvas, true);
                imagecopyresampled($canvas, $source, (int) (($canvasWidth - $width) / 2), (int) (($canvasHeight - $height) / 2), 0, 0, $width, $height, imagesx($source), imagesy($source));

                ob_start();
                $success = imagepng($canvas, null, 7);
                $contents = ob_get_clean();
                imagedestroy($canvas);
                if (! $success || ! is_string($contents) || ! $disk->put($this->variantPath($originalPath, $variant), $contents)) {
                    throw new RuntimeException('Gagal membuat aset launch screen iOS.');
                }
                $written[] = $this->variantPath($originalPath, $variant);
            }
        } catch (\Throwable $exception) {
            foreach ($written as $path) $disk->delete($path);
            imagedestroy($source);
            throw $exception;
        }

        imagedestroy($source);
        return $written;
    }

    public function variantPath(string $originalPath, string $variant): string
    {
        abort_unless(isset(self::VARIANTS[$variant]) || isset(self::IOS_SPLASH_VARIANTS[$variant]), 404);
        $extension = pathinfo($originalPath, PATHINFO_EXTENSION);
        $stem = substr($originalPath, 0, -strlen($extension) - 1);

        return $stem.'-'.$variant.'.png';
    }

    public function hasVariant(string $originalPath, string $variant): bool
    {
        return (isset(self::VARIANTS[$variant]) || isset(self::IOS_SPLASH_VARIANTS[$variant]))
            && Storage::disk('local')->exists($this->variantPath($originalPath, $variant));
    }

    public function ensureVariants(string $originalPath): bool
    {
        if (! preg_match('/^workspace-branding\/logo-[0-9A-HJKMNP-TV-Z]{26}\.(png|jpg|jpeg|webp)$/', $originalPath)) return false;

        $disk = Storage::disk('local');
        if (! $disk->exists($originalPath)) return false;
        $allReady = collect($this->variantNames())->every(fn (string $variant): bool => $this->hasVariant($originalPath, $variant));
        if ($allReady) return true;

        $lockPath = $disk->path('workspace-branding/.'.pathinfo($originalPath, PATHINFO_FILENAME).'.variants.lock');
        $lock = @fopen($lockPath, 'c');
        if (! is_resource($lock) || ! flock($lock, LOCK_EX)) {
            if (is_resource($lock)) fclose($lock);
            return false;
        }

        try {
            $allReady = collect($this->variantNames())->every(fn (string $variant): bool => $this->hasVariant($originalPath, $variant));
            if ($allReady) return true;

            $uploaded = new UploadedFile($disk->path($originalPath), basename($originalPath), $disk->mimeType($originalPath) ?: null, UPLOAD_ERR_OK, true);
            $this->generate($uploaded, $originalPath);

            return true;
        } catch (\Throwable) {
            return false;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function deleteVariants(string $originalPath): void
    {
        $disk = Storage::disk('local');
        foreach ($this->variantNames() as $variant) $disk->delete($this->variantPath($originalPath, $variant));
    }

    /** @return list<array{src:string,sizes:string,type:string,purpose:string}> */
    public function pwaIcons(WorkspaceBranding $branding): array
    {
        $path = $branding->storedLogoPath();
        if (! is_string($path) || ! $this->ensureVariants($path)) return [];

        return [
            ['src' => $branding->logoUrl('pwa-192'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $branding->logoUrl('pwa-512'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $branding->logoUrl('pwa-512'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];
    }

    /** @return list<string> */
    private function variantNames(): array
    {
        return [...array_keys(self::VARIANTS), ...array_keys(self::IOS_SPLASH_VARIANTS)];
    }
}
