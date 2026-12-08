<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class ProfilePhotoService
{
    /**
     * Resize/crop uploaded image to max 320x320 JPEG data URI for database persistence
     * across both local and read-only Vercel serverless environments.
     */
    public static function process(UploadedFile $file): string
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            return '';
        }

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($raw);
            if ($src !== false) {
                $srcW = imagesx($src);
                $srcH = imagesy($src);
                $side = min($srcW, $srcH);
                $cropX = (int) floor(($srcW - $side) / 2);
                $cropY = (int) floor(($srcH - $side) / 2);

                $targetSize = min(320, max(120, $side));
                $dst = imagecreatetruecolor($targetSize, $targetSize);
                if ($dst !== false) {
                    $white = imagecolorallocate($dst, 255, 255, 255);
                    imagefill($dst, 0, 0, $white);
                    imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetSize, $targetSize, $side, $side);

                    ob_start();
                    imagejpeg($dst, null, 82);
                    $jpegBytes = ob_get_clean();

                    imagedestroy($dst);
                    imagedestroy($src);

                    if (is_string($jpegBytes) && $jpegBytes !== '') {
                        return 'data:image/jpeg;base64,' . base64_encode($jpegBytes);
                    }
                } else {
                    imagedestroy($src);
                }
            }
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    /**
     * Resize uploaded equipment photo preserving aspect ratio up to 640px max side,
     * returning a compact JPEG data URI safe for database persistence.
     */
    public static function processEquipmentPhoto(UploadedFile $file): string
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            return '';
        }

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($raw);
            if ($src !== false) {
                $srcW = max(1, imagesx($src));
                $srcH = max(1, imagesy($src));
                $maxSide = max($srcW, $srcH);
                $scale = $maxSide > 640 ? (640 / $maxSide) : 1.0;

                $dstW = max(1, (int) round($srcW * $scale));
                $dstH = max(1, (int) round($srcH * $scale));
                $dst = imagecreatetruecolor($dstW, $dstH);

                if ($dst !== false) {
                    $white = imagecolorallocate($dst, 255, 255, 255);
                    imagefill($dst, 0, 0, $white);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

                    ob_start();
                    imagejpeg($dst, null, 82);
                    $jpegBytes = ob_get_clean();

                    imagedestroy($dst);
                    imagedestroy($src);

                    if (is_string($jpegBytes) && $jpegBytes !== '') {
                        return 'data:image/jpeg;base64,' . base64_encode($jpegBytes);
                    }
                } else {
                    imagedestroy($src);
                }
            }
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    /**
     * Decode a stored data URI (`data:image/...;base64,...`) into binary payload & MIME type
     * so images can be served via dedicated HTTP endpoints rather than inlined in HTML.
     *
     * @return array{mime: string, binary: string}|null
     */
    public static function decodeDataUri(?string $dataUri): ?array
    {
        if (!is_string($dataUri) || $dataUri === '') {
            return null;
        }

        if (!preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $dataUri, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            return null;
        }

        return [
            'mime' => $matches[1],
            'binary' => $binary,
        ];
    }
}
