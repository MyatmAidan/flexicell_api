<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class ImageHelper
{
    /**
     * Read uploaded files or base64/filename arrays from a multipart or JSON request.
     *
     * @return array<int, string|UploadedFile>|null
     */
    public static function resolveRequestImages(Request $request, string $key = 'image'): ?array
    {
        $files = $request->file($key);
        if ($files instanceof UploadedFile) {
            return [$files];
        }
        if (is_array($files)) {
            $files = array_values(array_filter($files, fn ($file) => $file instanceof UploadedFile));
            if ($files !== []) {
                return $files;
            }
        }

        $input = $request->input($key);
        if (is_array($input) && $input !== []) {
            return $input;
        }

        return null;
    }

    public static function requestHasImages(Request $request, string $key = 'image'): bool
    {
        if ($request->hasFile($key)) {
            return true;
        }

        $input = $request->input($key);

        return is_array($input) && $input !== [];
    }

    /**
     * Process an array of base64 strings, existing filenames, or uploaded files.
     *
     * @param  array<int, string|UploadedFile>|null  $images
     * @return list<string>|null
     */
    public static function processImageArray(?array $images, string $folder): ?array
    {
        if ($images === null || $images === []) {
            return null;
        }

        $files = [];
        foreach ($images as $img) {
            if ($img instanceof UploadedFile) {
                $stored = $img->store($folder, 'public');
                $files[] = basename($stored);
            } elseif (is_string($img) && preg_match('/^data:image\/(\w+);base64,/', $img)) {
                $saved = self::saveBase64Image($img, $folder);
                if ($saved) {
                    $files[] = $saved;
                }
            } elseif (is_string($img) && $img !== '') {
                $files[] = basename($img);
            }
        }

        return $files !== [] ? $files : null;
    }

    public static function saveBase64Image(string $dataUrl, string $folder): ?string
    {
        if (! preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $matches)) {
            return null;
        }

        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $data = preg_replace('/^data:image\/\w+;base64,/', '', $dataUrl);
        $data = str_replace(' ', '+', $data);
        $decoded = base64_decode($data);
        if ($decoded === false) {
            return null;
        }

        $filename = uniqid($folder . '_') . '.' . $extension;
        Storage::disk('public')->put($folder . '/' . $filename, $decoded);

        return $filename;
    }

    /**
     * @param  list<string>|null  $filenames
     */
    public static function deleteImages(?array $filenames, string $folder): void
    {
        if ($filenames === null) {
            return;
        }

        foreach ($filenames as $file) {
            if ($file) {
                Storage::disk('public')->delete($folder . '/' . basename($file));
            }
        }
    }

    public static function mergeImageUpdates(
        ?array $existing,
        ?array $incoming,
        string $folder
    ): ?array {
        $existingImages = is_array($existing) ? array_values($existing) : [];

        if ($incoming === null) {
            return $existingImages !== [] ? $existingImages : null;
        }

        $uploads = [];
        $keepNames = [];
        foreach ($incoming as $img) {
            if ($img instanceof UploadedFile || (is_string($img) && preg_match('/^data:image\//', $img))) {
                $uploads[] = $img;
            } elseif (is_string($img) && $img !== '') {
                $keepNames[] = basename($img);
            }
        }

        $storedNew = self::processImageArray($uploads !== [] ? $uploads : null, $folder) ?? [];

        if ($uploads !== [] && $keepNames === []) {
            $newImages = array_values(array_unique(array_merge($existingImages, $storedNew)));

            return $newImages !== [] ? $newImages : null;
        }

        $newImages = array_values(array_unique(array_merge($keepNames, $storedNew)));
        $removed = array_diff($existingImages, $newImages);
        self::deleteImages(array_values($removed), $folder);

        return $newImages !== [] ? $newImages : null;
    }
}
