<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\HRIS\Domain\Models\Claim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClaimAttachmentUploadController
{
    public function store(Request $request, ?Claim $claim = null): JsonResponse
    {
        if ($claim) {
            Gate::authorize('update', $claim);
            abort_unless(in_array($claim->status, ['draft', 'needs_revision'], true), 404);
        } else {
            Gate::authorize('create', Claim::class);
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,heic,heif', 'max:5120'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg', 'max:512'],
        ], [
            'file.required' => 'Pilih file bukti nota terlebih dahulu.',
            'file.mimes' => 'File bukti harus berupa PDF atau gambar JPG, PNG, WEBP, HEIC.',
            'file.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $extension = strtolower($validated['file']->guessExtension() ?: $validated['file']->extension() ?: 'bin');
        if (! in_array($extension, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Ekstensi file tidak didukung.']);
        }
        $token = (string) Str::ulid().'.'.$extension;
        $originalName = mb_substr($validated['file']->getClientOriginalName(), 0, 255);
        $originalName = preg_replace('/^bukti-nota(?=$|[-_.])/i', 'lampiran', $originalName) ?: 'lampiran';
        $directory = trim((string) config('hris.claim_attachment_temp_prefix', 'temp/claim-reimbursement'), '/').'/'.(string) $request->user()->getKey();
        $disk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
        $isPdf = $validated['file']->getMimeType() === 'application/pdf';
        if ($isPdf && ! $request->file('thumbnail')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Pratinjau PDF gagal dibuat. Pilih kembali file PDF tersebut.']);
        }
        $stored = $disk->putFileAs($directory, $validated['file'], $token, [
            'visibility' => 'private',
            'ContentType' => $validated['file']->getMimeType() ?: 'application/octet-stream',
        ]);
        abort_unless($stored, 500, 'File bukti gagal disimpan ke penyimpanan sementara.');
        if ($thumbnail = $request->file('thumbnail')) {
            $thumbnailStored = $disk->putFileAs($directory, $thumbnail, $token.'.preview.jpg', ['visibility' => 'private', 'ContentType' => 'image/jpeg']);
            if (! $thumbnailStored) {
                $disk->delete($stored);
                abort(500, 'Thumbnail PDF gagal disimpan ke penyimpanan sementara.');
            }
        }

        return response()->json([
            'token' => $token,
            'name' => $originalName,
            'mime_type' => $validated['file']->getMimeType(),
            'size_bytes' => $validated['file']->getSize(),
        ]);
    }
}
