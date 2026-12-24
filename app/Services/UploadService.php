<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Builder image uploads → public/uploads/drafts/{code}/.
 *
 * Rules: JPEG/PNG/WebP/GIF only, ≤ 5 MB, re-encoded to WebP via GD
 * (strips EXIF + any embedded payloads), resized to fit 1600×1600.
 * Filenames are random — originals never reach disk paths.
 */
class UploadService
{
    private const MAX_BYTES  = 5 * 1024 * 1024;
    private const MAX_DIM    = 1600;
    private const MIME_TO_FN = [
        'image/jpeg' => 'imagecreatefromjpeg',
        'image/png'  => 'imagecreatefrompng',
        'image/webp' => 'imagecreatefromwebp',
        'image/gif'  => 'imagecreatefromgif',
    ];

    /**
     * Store an uploaded image for a draft. Returns the public URL path.
     * @throws \RuntimeException on any validation/processing failure.
     */
    public function storeDraftImage(?UploadedFile $file, string $code): string
    {
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            throw new \RuntimeException('No file received');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new \RuntimeException('Images must be 5 MB or smaller');
        }
        $mime = $file->getMimeType();
        $loader = self::MIME_TO_FN[$mime] ?? null;
        if ($loader === null || ! function_exists($loader)) {
            throw new \RuntimeException('Only JPEG, PNG, WebP or GIF images are allowed');
        }

        $code = preg_replace('/[^a-zA-Z0-9]/', '', $code);
        if ($code === '') {
            throw new \RuntimeException('Invalid draft');
        }
        $dir = FCPATH . 'uploads/drafts/' . $code;
        if (! is_dir($dir) && ! mkdir($dir, 0755, true)) {
            throw new \RuntimeException('Upload storage unavailable');
        }

        $src = @$loader($file->getTempName());
        if (! $src) {
            throw new \RuntimeException('That file is not a readable image');
        }

        [$dst, $w, $h] = $this->resizeToFit($src);

        $name = bin2hex(random_bytes(8)) . '.webp';
        if (! function_exists('imagewebp') || ! imagewebp($dst, $dir . '/' . $name, 82)) {
            imagedestroy($dst);
            imagedestroy($src);
            throw new \RuntimeException('Could not process that image');
        }
        imagedestroy($dst);
        imagedestroy($src);

        return '/uploads/drafts/' . $code . '/' . $name;
    }

    /** Fit inside MAX_DIM × MAX_DIM preserving aspect; returns [gd, w, h]. */
    private function resizeToFit($src): array
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            throw new \RuntimeException('That file is not a readable image');
        }
        $scale = min(1, self::MAX_DIM / $w, self::MAX_DIM / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return [$dst, $nw, $nh];
    }
}
