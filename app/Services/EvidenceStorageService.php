<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EvidenceStorageService
{
    private const DISK = 'local';
    private const DIRECTORY = 'evidence';

    public function store(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException(
                'Upload file gagal. Kode upload PHP: ' . $file->getError()
            );
        }

        $temporaryPath = $file->getPathname();

        if (
            ! is_string($temporaryPath)
            || trim($temporaryPath) === ''
            || ! is_file($temporaryPath)
            || ! is_readable($temporaryPath)
        ) {
            throw new RuntimeException(
                'File upload tidak memiliki temporary path yang valid. ' .
                    'Periksa upload_tmp_dir pada php.ini dan permission folder temporary PHP.'
            );
        }

        $contents = file_get_contents($temporaryPath);

        if ($contents === false) {
            throw new RuntimeException(
                'File upload tidak dapat dibaca dari temporary folder PHP.'
            );
        }

        $disk = Storage::disk(self::DISK);
        $disk->makeDirectory(self::DIRECTORY);

        $extension = strtolower($file->getClientOriginalExtension());
        $extension = $extension !== '' ? $extension : 'bin';
        $filename = Str::random(40) . '.' . $extension;
        $path = self::DIRECTORY . '/' . $filename;

        if (! $disk->put($path, $contents)) {
            throw new RuntimeException(
                'File upload gagal ditulis ke storage/app/private/evidence.'
            );
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        $path = trim((string) $path);

        if ($path === '') {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
    }
}
