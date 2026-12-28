<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\BrandingAssetGenerator;
use App\Modules\Core\Application\Services\WorkspaceBranding;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use Core\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WorkspaceBrandingController extends Controller
{
    public function manifest(WorkspaceBranding $branding, BrandingAssetGenerator $assets): JsonResponse
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $manifest['name'] = $branding->fullName();
        $manifest['short_name'] = $branding->name();
        $manifest['description'] = $branding->fullName();
        $customIcons = $assets->pwaIcons($branding);
        if ($customIcons !== []) $manifest['icons'] = $customIcons;

        return response()->json($manifest)->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function edit(WorkspaceBranding $branding): View
    {
        $this->authorizeManage();
        return view('modules.core.branding', ['brandName' => $branding->name(), 'logoUrl' => $branding->logoUrl()]);
    }

    public function update(Request $request, WorkspaceBranding $branding, AuditLogger $audit, BrandingAssetGenerator $assets): RedirectResponse
    {
        $this->authorizeManage();
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'min:2', 'max:40', 'regex:/^[\pL\pN][\pL\pN .&\'-]*$/u'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'brand_name.regex' => 'Nama brand hanya boleh berisi huruf, angka, spasi, titik, tanda hubung, dan &.',
            'logo.image' => 'Logo harus berupa gambar PNG, JPEG, atau WebP.',
            'logo.mimes' => 'Format logo yang didukung: PNG, JPEG, dan WebP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        $oldName = $branding->name();
        $oldPath = Setting::getUserValue('workspace.branding.logo_path', null, 0);
        $newPath = $oldPath;
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $extension = strtolower($file->extension());
            $newPath = 'workspace-branding/logo-'.Str::ulid().'.'.$extension;
            if (! Storage::disk('local')->putFileAs('workspace-branding', $file, basename($newPath))) {
                abort(500, 'Logo gagal disimpan.');
            }
            try {
                $assets->generate($file, $newPath);
            } catch (RuntimeException $exception) {
                Storage::disk('local')->delete($newPath);
                $assets->deleteVariants($newPath);

                return back()->withErrors(['logo' => $exception->getMessage()])->withInput();
            }
        }

        Setting::setValue('workspace.branding.name', trim($data['brand_name']), 'workspace.branding');
        if ($newPath !== $oldPath) {
            Setting::setValue('workspace.branding.logo_path', $newPath, 'workspace.branding');
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
                $assets->deleteVariants($oldPath);
            }
        }
        $audit->record('workspace.branding.updated', null, null, ['logo_updated' => $newPath !== $oldPath], ['brand_name' => $oldName], ['brand_name' => trim($data['brand_name'])]);

        return back()->with('status', 'Identitas aplikasi berhasil diperbarui.');
    }

    public function logo(Request $request, BrandingAssetGenerator $assets): BinaryFileResponse
    {
        $path = Setting::getUserValue('workspace.branding.logo_path', null, 0);
        abort_unless(is_string($path) && preg_match('/^workspace-branding\/logo-[0-9A-HJKMNP-TV-Z]{26}\.(png|jpg|jpeg|webp)$/', $path), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        $variant = $request->query('variant', 'app');
        abort_unless(is_string($variant) && in_array($variant, [
            'navbar', 'app', 'favicon', 'favicon-32', 'apple-touch', 'pwa-192', 'pwa-512', 'loading',
            'ios-splash-phone-portrait', 'ios-splash-phone-landscape', 'ios-splash-tablet-portrait', 'ios-splash-tablet-landscape',
        ], true), 404);
        $variantsReady = $assets->ensureVariants($path);
        $variantPath = $assets->variantPath($path, $variant);
        $variantReady = $variantsReady && $assets->hasVariant($path, $variant);
        $responsePath = $variantReady ? Storage::disk('local')->path($variantPath) : Storage::disk('local')->path($path);

        return response()->file($responsePath, [
            'Content-Type' => $variantReady ? 'image/png' : (Storage::disk('local')->mimeType($path) ?: 'application/octet-stream'),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeManage(): void
    {
        $user = auth()->user();
        abort_unless($user?->hasRole('super_admin') || ($user?->can('access_settings') && $user?->can('manage_workspace_branding')), 403);
    }
}
