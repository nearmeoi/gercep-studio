<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Central resolver for private uploads (project documents and commission proofs).
 *
 * Local deployments keep files on disk, while cloud deployments can point
 * PRIVATE_FILESYSTEM_DISK at the "r2" or "s3" disk without touching controllers.
 */
final class PrivateStorage
{
    public static function diskName(): string
    {
        $disk = config('filesystems.private_disk', 'local');

        return is_string($disk) && $disk !== '' ? $disk : 'local';
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }
}
