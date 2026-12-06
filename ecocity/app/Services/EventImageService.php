<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class EventImageService
{
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Обработать загруженное изображение средствами GD и сохранить превью 400x225 и 1200x675 в WebP.
     *
     * @return array{thumb: string, full: string}
     */
    public function processAndStore(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath) {
            throw new InvalidArgumentException('Не удалось прочитать загруженный файл.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath);
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Допустимы только изображения JPEG, PNG или WebP.');
        }

        $info = @getimagesize($realPath);
        if (! $info || $info[0] < 800 || $info[1] < 450) {
            throw new InvalidArgumentException('Размер изображения должен быть не менее 800×450 пикселей.');
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $source) {
            throw new InvalidArgumentException('Не удалось декодировать изображение.');
        }

        $baseName = Str::uuid()->toString();
        $thumbPath = "events/{$baseName}_thumb.webp";
        $fullPath = "events/{$baseName}_full.webp";

        try {
            $fullData = $this->renderResizedWebp($source, $info[0], $info[1], 1200, 675);
            $thumbData = $this->renderResizedWebp($source, $info[0], $info[1], 400, 225);
        } finally {
            imagedestroy($source);
        }

        Storage::disk('public')->put($fullPath, $fullData);
        Storage::disk('public')->put($thumbPath, $thumbData);

        return [
            'thumb' => $thumbPath,
            'full' => $fullPath,
        ];
    }

    public function delete(?string $thumbPath, ?string $fullPath): void
    {
        if ($thumbPath) {
            Storage::disk('public')->delete($thumbPath);
        }
        if ($fullPath) {
            Storage::disk('public')->delete($fullPath);
        }
    }

    private function renderResizedWebp(\GdImage $source, int $srcW, int $srcH, int $dstW, int $dstH): string
    {
        $targetRatio = $dstW / $dstH;
        $srcRatio = $srcW / $srcH;

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
            $cropX = (int) floor(($srcW - $cropW) / 2);
            $cropY = 0;
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
            $cropX = 0;
            $cropY = (int) floor(($srcH - $cropH) / 2);
        }

        $canvas = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        imagecopyresampled($canvas, $source, 0, 0, $cropX, $cropY, $dstW, $dstH, $cropW, $cropH);

        ob_start();
        imagewebp($canvas, null, 85);
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        return $binary;
    }
}
