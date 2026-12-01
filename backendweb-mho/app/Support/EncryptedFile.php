<?php

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * At-rest encryption for uploaded document bytes.
 *
 * The stored file is `MAGIC . Crypt::encryptString(raw bytes)` written to the
 * exact same public-disk path the app already uses, so the storage layout and
 * every `*_path` column stay unchanged - only the bytes on disk change.
 *
 * Reads tolerate legacy plaintext: a file without the MAGIC prefix is returned
 * verbatim, so the app keeps working before, during and after the one-time
 * backfill, and a half-migrated storage directory is never unreadable.
 *
 * The `*_path` columns themselves are deliberately left plaintext - they are
 * opaque storage keys, and the mobile and blade clients derive the file
 * extension (to decide image vs. PDF) from them.
 */
final class EncryptedFile
{
    public const DISK = 'public';

    /** Marks a payload as encrypted so legacy plaintext files stay readable. */
    public const MAGIC = 'MHOENCv1:';

    public static function disk(): FilesystemAdapter
    {
        return Storage::disk(self::DISK);
    }

    /**
     * Normalise a stored path: drop an optional `storage/` prefix and any
     * leading slash left over from legacy rows.
     */
    public static function normalize(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $path = trim($path);

        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return ltrim($path, '/');
    }

    /**
     * Encrypt an upload and write it to the public disk.
     *
     * @return string the stored (relative) path
     */
    public static function store(UploadedFile $file, string $directory, ?string $name = null): string
    {
        $name ??= $file->hashName();
        $path = trim($directory, '/').'/'.$name;

        $bytes = @file_get_contents($file->getRealPath());
        $payload = self::encryptBytes($bytes === false ? '' : $bytes);

        // A short write would leave an unreadable file behind, so treat it as
        // a hard failure rather than storing a path to a corrupt blob.
        if (! self::disk()->put($path, $payload) || self::disk()->size($path) !== strlen($payload)) {
            throw new RuntimeException('Unable to write encrypted file at '.$path);
        }

        return $path;
    }

    public static function exists(?string $path): bool
    {
        $normalized = self::normalize($path);

        return $normalized !== null && self::disk()->exists($normalized);
    }

    /**
     * Read a file back as plaintext bytes.
     *
     * Returns null when the file is missing, or when it looks encrypted but
     * cannot be decrypted (e.g. the app key was rotated).
     */
    public static function get(?string $path): ?string
    {
        $normalized = self::normalize($path);

        if ($normalized === null) {
            return null;
        }

        $raw = self::disk()->get($normalized);

        if ($raw === null) {
            return null;
        }

        return self::decryptBytes($raw);
    }

    /**
     * Stream a decrypted file as a download/inline response.
     *
     * The plaintext is staged in a temp file so Symfony can sniff the real
     * MIME type; the temp copy (never the stored file) is deleted after send.
     */
    public static function response(?string $path): ?BinaryFileResponse
    {
        $bytes = self::get($path);

        if ($bytes === null) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'mhoenc_');

        if ($tmp === false || @file_put_contents($tmp, $bytes) === false) {
            return null;
        }

        return response()->file($tmp)->deleteFileAfterSend(true);
    }

    public static function delete(?string $path): void
    {
        $normalized = self::normalize($path);

        if ($normalized !== null) {
            self::disk()->delete($normalized);
        }
    }

    public static function encryptBytes(string $plain): string
    {
        return self::MAGIC.Crypt::encryptString($plain);
    }

    /** Returns plaintext for both encrypted and legacy plaintext input. */
    public static function decryptBytes(string $raw): ?string
    {
        if (! str_starts_with($raw, self::MAGIC)) {
            return $raw;
        }

        try {
            return Crypt::decryptString(substr($raw, strlen(self::MAGIC)));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Check the MAGIC marker without pulling the whole file into memory.
     */
    public static function isEncrypted(?string $path): bool
    {
        $normalized = self::normalize($path);

        if ($normalized === null || ! self::disk()->exists($normalized)) {
            return false;
        }

        $stream = self::disk()->readStream($normalized);

        if ($stream === null) {
            return false;
        }

        try {
            $head = fread($stream, strlen(self::MAGIC));
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $head === self::MAGIC;
    }

    /**
     * Encrypt one stored file in place.
     *
     * @return bool true when the file was rewritten, false when it was missing
     *              or already encrypted
     */
    public static function encryptInPlace(?string $path): bool
    {
        $normalized = self::normalize($path);

        if ($normalized === null) {
            return false;
        }

        $raw = self::disk()->get($normalized);

        if ($raw === null || str_starts_with($raw, self::MAGIC)) {
            return false;
        }

        $payload = self::encryptBytes($raw);

        self::disk()->put($normalized, $payload);

        // Confirm the rewrite round-trips before trusting it; a short or
        // corrupt write would otherwise destroy the only copy of the file.
        if (self::disk()->get($normalized) === $payload && self::decryptBytes($payload) === $raw) {
            return true;
        }

        self::disk()->put($normalized, $raw);

        return false;
    }
}
