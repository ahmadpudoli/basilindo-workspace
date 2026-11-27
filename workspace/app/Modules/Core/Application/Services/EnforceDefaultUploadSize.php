<?php

namespace App\Modules\Core\Application\Services;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class EnforceDefaultUploadSize
{
    public function handle(Request $request, Closure $next): mixed
    {
        $maximumBytes = (int) config('uploads.max_file_size_kb', 5120) * 1024;

        foreach ($this->uploadedFiles($request->allFiles()) as [$name, $file]) {
            if ($file->isValid() && $file->getSize() > $maximumBytes) {
                throw ValidationException::withMessages([$name => 'Ukuran setiap file maksimal 5 MB.']);
            }
        }

        return $next($request);
    }

    /** @return iterable<array{string, UploadedFile}> */
    private function uploadedFiles(array $files, string $prefix = ''): iterable
    {
        foreach ($files as $key => $file) {
            $name = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if ($file instanceof UploadedFile) yield [$name, $file];
            elseif (is_array($file)) yield from $this->uploadedFiles($file, $name);
        }
    }
}
