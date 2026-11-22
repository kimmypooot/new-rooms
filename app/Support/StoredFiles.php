<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a stored file by the path kept in the database. A path is either on
 * the app's private disk (files uploaded here) or relative to the legacy rooms
 * folder (`rooms.legacy_root`, files imported from the old app). Never a public
 * URL, and a legacy path can not leave the legacy folder.
 */
class StoredFiles
{
    public static function exists(?string $path): bool
    {
        return $path !== null && $path !== '' && (Storage::exists($path) || self::legacyPath($path) !== null);
    }

    /**
     * Sends the file to be shown in the browser (`$inline`) or saved, under `$name`.
     */
    public static function serve(string $path, string $name, bool $inline = true): StreamedResponse|BinaryFileResponse
    {
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=3600'];
        $disposition = $inline ? 'inline' : 'attachment';

        if (Storage::exists($path)) {
            return Storage::response($path, $name, $headers, $disposition);
        }

        $legacy = self::legacyPath($path);
        abort_if($legacy === null, 404);

        return response()->file($legacy, $headers + ['Content-Disposition' => "{$disposition}; filename=\"{$name}\""]);
    }

    /**
     * The absolute path of a legacy file, or null when it is missing or outside the legacy folder.
     */
    private static function legacyPath(string $path): ?string
    {
        $root = config('rooms.legacy_root');
        $root = $root ? realpath($root) : false;

        if ($root === false) {
            return null;
        }

        $full = realpath($root.DIRECTORY_SEPARATOR.ltrim(str_replace('\\', '/', preg_replace('#^(\.\./)+#', '', $path)), '/'));

        return $full !== false && is_file($full) && str_starts_with($full, $root.DIRECTORY_SEPARATOR) ? $full : null;
    }
}
