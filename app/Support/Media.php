<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media
{
    /** Widths offered to the browser for images that can be resized. */
    private const array WIDTHS = [240, 400, 600, 800, 1100, 1500, 1920];

    /** Widest image kept after an upload. */
    private const int MAX_WIDTH = 1920;

    /** Public URL for a stored path or an absolute image URL. */
    public static function url(?string $path, int $width = 900): string
    {
        if (blank($path)) {
            return asset('images/placeholder.svg');
        }

        if (str_starts_with($path, 'https://images.unsplash.com/')) {
            return strtok($path, '?')."?auto=format&fit=crop&q=75&w={$width}";
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.$path);
    }

    /** A srcset up to the given width, or null when only one size of the image exists. */
    public static function srcset(?string $path, int $maxWidth = 1100): ?string
    {
        if (! str_starts_with((string) $path, 'https://images.unsplash.com/')) {
            return null;
        }

        return collect(self::WIDTHS)
            ->filter(fn (int $width): bool => $width <= $maxWidth)
            ->map(fn (int $width): string => self::url($path, $width)." {$width}w")
            ->implode(', ');
    }

    /** Store an upload as a resized WebP so pages stay fast; falls back to the original file. */
    public static function store(UploadedFile $file, string $folder, int $maxWidth = self::MAX_WIDTH, string $disk = 'public'): string
    {
        $webp = self::toWebp($file, $maxWidth);

        if ($webp === null) {
            return (string) $file->store($folder, $disk);
        }

        $path = $folder.'/'.Str::random(40).'.webp';
        Storage::disk($disk)->put($path, $webp);

        return $path;
    }

    /** Remove an uploaded file; remote URLs are left alone. */
    public static function delete(?string $path): void
    {
        if (filled($path) && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }

    private static function toWebp(UploadedFile $file, int $maxWidth): ?string
    {
        $size = @getimagesize($file->getRealPath());

        /** Very large photos would not fit in memory once decoded. */
        if (! function_exists('imagewebp') || $size === false || $size[0] * $size[1] > 24_000_000) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image instanceof GdImage) {
            return null;
        }

        $image = self::upright($image, $file);
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        if (imagesx($image) > $maxWidth) {
            $resized = imagescale($image, $maxWidth);

            if ($resized instanceof GdImage) {
                imagesavealpha($resized, true);
                $image = $resized;
            }
        }

        ob_start();
        $isEncoded = imagewebp($image, null, 82);
        $contents = (string) ob_get_clean();

        return $isEncoded && $contents !== '' ? $contents : null;
    }

    /** Phones store rotation as metadata that WebP conversion would lose. */
    private static function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            return $image;
        }

        $angle = match ((int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        $rotated = $angle === 0 ? $image : imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
