<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\ImageManager;

/**
 * Sicherer Bild-Upload: nur JPG/PNG/WebP, verkleinert und neu kodiert (entfernt Metadaten und
 * eingeschleusten Code), zufälliger Dateiname auf der public-Disk.
 */
final class ImageUpload
{
    /**
     * @return list<string>
     */
    public static function rules(bool $required = false): array
    {
        // Pixelgrenze schützt vor Dekompressionsbomben (kleine Datei, riesiges Bild → Speicherüberlauf).
        return [$required ? 'required' : 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];
    }

    /**
     * @throws ValidationException wenn die Datei sich nicht als Bild lesen lässt (Fehler am Feld $field)
     */
    public static function store(UploadedFile $file, string $dir, int $maxWidth = 1600, string $field = 'image'): string
    {
        $extension = match (strtolower($file->getClientOriginalExtension())) {
            'png' => 'png',
            'webp' => 'webp',
            default => 'jpg',
        };

        try {
            $image = ImageManager::usingDriver(Driver::class)->decodePath($file->getRealPath());
            $encoded = $image->scaleDown(width: $maxWidth)->encodeUsingFileExtension($extension);
        } catch (ImageException) {
            throw ValidationException::withMessages([$field => (string) __('admin.common.image_unreadable')]);
        }

        $path = trim($dir, '/').'/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, (string) $encoded);

        return $path;
    }

    /**
     * Ersetzt oder entfernt ein gespeichertes Bild. Das neue Bild wird zuerst gespeichert –
     * scheitert es, bleibt das alte erhalten.
     */
    public static function replace(?string $current, ?UploadedFile $file, bool $remove, string $dir, int $maxWidth = 1600, string $field = 'image'): ?string
    {
        if ($file) {
            $new = self::store($file, $dir, $maxWidth, $field);
            self::delete($current);

            return $new;
        }
        if ($remove) {
            self::delete($current);

            return null;
        }

        return $current;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
