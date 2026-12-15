<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\Core\Http\Requests\AccountProfilePhotoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AccountProfilePhotoController extends Controller
{
    private const DISK = 's3';

    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function show(Request $request, int $user): StreamedResponse
    {
        abort_unless((int) $request->user()->getKey() === $user, 404);
        $photo = DB::table('account_profile_photos')->where('user_id', $user)->first();
        abort_unless($photo && $photo->disk === self::DISK && in_array($photo->mime_type, self::ALLOWED_MIME_TYPES, true), 404);

        $stream = Storage::disk($photo->disk)->readStream($photo->object_key);
        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $photo->mime_type,
            'Content-Disposition' => 'inline; filename="profile-photo"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(AccountProfilePhotoRequest $request, AuditLogger $audit): RedirectResponse
    {
        $file = $request->file('photo');
        $mimeType = $file->getMimeType();
        abort_unless(in_array($mimeType, self::ALLOWED_MIME_TYPES, true), 422, 'Format foto tidak didukung.');

        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };
        $objectKey = 'workspace/account-profile-photos/'.Str::ulid().'.'.$extension;
        $userId = $request->user()->getKey();
        $oldPhoto = DB::table('account_profile_photos')->where('user_id', $userId)->first();

        try {
            $stored = Storage::disk(self::DISK)->putFileAs(dirname($objectKey), $file, basename($objectKey), [
                'ContentType' => $mimeType,
                'visibility' => 'private',
            ]);
            if (! $stored) {
                throw new \RuntimeException('Foto profil gagal disimpan ke object storage.');
            }

            DB::table('account_profile_photos')->updateOrInsert(
                ['user_id' => $userId],
                [
                    'disk' => self::DISK,
                    'object_key' => $objectKey,
                    'mime_type' => $mimeType,
                    'file_size' => $file->getSize(),
                    'updated_at' => now(),
                    'created_at' => $oldPhoto?->created_at ?? now(),
                ],
            );
        } catch (Throwable) {
            try {
                Storage::disk(self::DISK)->delete($objectKey);
            } catch (Throwable) {
                // Preserve the existing photo and return a safe message if cleanup also fails.
            }

            return back()->withErrors(['photo' => 'Foto profil gagal disimpan. Silakan coba kembali.']);
        }

        if ($oldPhoto && $oldPhoto->disk && $oldPhoto->object_key) {
            Storage::disk($oldPhoto->disk)->delete($oldPhoto->object_key);
        }

        $audit->record('account.profile_photo.updated', $request->user(), metadata: [
            'mime_type' => $mimeType,
            'file_size' => $file->getSize(),
        ], oldValues: [
            'photo_present' => (bool) $oldPhoto,
        ], newValues: [
            'photo_present' => true,
            'mime_type' => $mimeType,
            'file_size' => $file->getSize(),
        ]);

        return redirect()->route('workspace.account.settings', ['section' => 'summary'])->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $userId = $request->user()->getKey();
        $photo = DB::table('account_profile_photos')->where('user_id', $userId)->first();
        if ($photo) {
            DB::table('account_profile_photos')->where('user_id', $userId)->delete();
            if ($photo->disk && $photo->object_key) {
                Storage::disk($photo->disk)->delete($photo->object_key);
            }
        }

        $audit->record('account.profile_photo.deleted', $request->user(), metadata: [
            'photo_removed' => (bool) $photo,
        ]);

        return redirect()->route('workspace.account.settings', ['section' => 'summary'])->with('status', 'Foto profil berhasil dihapus.');
    }
}
