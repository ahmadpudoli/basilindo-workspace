<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\WorkspaceBranding;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use Core\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WorkspaceBrandingController extends Controller
{
    public function manifest(WorkspaceBranding $branding): JsonResponse
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $manifest['name'] = $branding->fullName();
        $manifest['short_name'] = $branding->name();
        $manifest['description'] = $branding->fullName();
        array_unshift($manifest['icons'], [
            'src' => $branding->logoUrl(),
            'sizes' => 'any',
            'purpose' => 'any',
        ]);

        return response()->json($manifest)->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function edit(WorkspaceBranding $branding): View
    {
        $this->authorizeManage();
        return view('modules.core.branding', ['brandName' => $branding->name(), 'logoUrl' => $branding->logoUrl()]);
    }

    public function update(Request $request, WorkspaceBranding $branding, AuditLogger $audit): RedirectResponse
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
        }

        Setting::setValue('workspace.branding.name', trim($data['brand_name']), 'workspace.branding');
        if ($newPath !== $oldPath) {
            Setting::setValue('workspace.branding.logo_path', $newPath, 'workspace.branding');
            if ($oldPath) Storage::disk('local')->delete($oldPath);
        }
        $audit->record('workspace.branding.updated', null, null, ['logo_updated' => $newPath !== $oldPath], ['brand_name' => $oldName], ['brand_name' => trim($data['brand_name'])]);

        return back()->with('status', 'Identitas aplikasi berhasil diperbarui.');
    }

    public function logo(): BinaryFileResponse
    {
        $path = Setting::getUserValue('workspace.branding.logo_path', null, 0);
        abort_unless(is_string($path) && preg_match('/^workspace-branding\/logo-[0-9A-HJKMNP-TV-Z]{26}\.(png|jpg|jpeg|webp)$/', $path), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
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
