<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileService
{
    public const DISK = 'local';

    private const ALLOWED_INLINE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'application/pdf',
    ];

    private const ALLOWED_BASE64_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const COMPRESSIBLE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Simpan berkas unggahan ke penyimpanan privat.
     * Jika berkas berupa foto (JPG/PNG/WebP), otomatis dikompresi, diperbaiki orientasi EXIF,
     * dan diberi watermark kontekstual; berkas non-gambar (mis. PDF) disimpan apa adanya.
     *
     * @param  array<int, string>  $watermarkLines
     */
    public function storeUploadedFile(
        UploadedFile $file,
        string $directory,
        array $watermarkLines = [],
        int $maxDim = 1280,
        int $quality = 78
    ): array {
        $detectedMime = $file->getMimeType() ?: 'application/octet-stream';
        $originalName = $this->sanitizeFilename($file->getClientOriginalName());

        if (in_array($detectedMime, self::COMPRESSIBLE_MIMES, true)) {
            $realPath = $file->getRealPath();
            $rawBinary = $realPath ? @file_get_contents($realPath) : false;

            if (is_string($rawBinary) && strlen($rawBinary) > 0) {
                $imageInfo = @getimagesizefromstring($rawBinary);
                if (is_array($imageInfo)) {
                    $exifOrientation = $detectedMime === 'image/jpeg' ? $this->readExifOrientation($realPath) : 1;
                    $lines = ! empty($watermarkLines) ? $watermarkLines : $this->defaultWatermarkLines();
                    [$processedBinary, $ext, $outMime] = $this->processImageBinary(
                        $rawBinary,
                        $imageInfo,
                        strtolower($file->extension() ?: 'jpg'),
                        $detectedMime,
                        $maxDim,
                        $quality,
                        $lines,
                        $exifOrientation
                    );

                    $filename = now()->format('Ymd_His').'_'.Str::random(16).'.'.$ext;
                    $path = trim($directory, '/').'/'.$filename;
                    Storage::disk(self::DISK)->put($path, $processedBinary);

                    return [
                        'path' => $path,
                        'original_name' => $originalName,
                        'mime_type' => $outMime,
                        'file_size' => strlen($processedBinary),
                    ];
                }
            }
        }

        $extension = strtolower($file->extension() ?: $file->guessExtension() ?: 'bin');
        $filename = now()->format('Ymd_His').'_'.Str::random(16).'.'.$extension;
        $path = $file->storeAs(trim($directory, '/'), $filename, self::DISK);

        return [
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => $detectedMime,
            'file_size' => $file->getSize() ?: 0,
        ];
    }

    /**
     * Simpan foto selfie base64 ke penyimpanan privat dengan kompresi ringan & watermark.
     *
     * @param  array<int, string>  $watermarkLines
     */
    public function storeBase64Image(
        string $dataUri,
        string $directory,
        array $watermarkLines = [],
        int $maxDim = 640,
        int $quality = 72
    ): string {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUri, $matches)) {
            throw new \InvalidArgumentException('Format foto selfie tidak valid. Gunakan gambar JPEG, PNG, atau WebP.');
        }

        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) < 100) {
            throw new \InvalidArgumentException('Data foto selfie rusak atau terlalu kecil.');
        }

        if (strlen($binary) > 10 * 1024 * 1024) {
            throw new \InvalidArgumentException('Ukuran foto selfie melebihi batas maksimum 10 MB.');
        }

        $imageInfo = @getimagesizefromstring($binary);
        $realMime = is_array($imageInfo) ? ($imageInfo['mime'] ?? null) : null;

        if (! $realMime || ! isset(self::ALLOWED_BASE64_MIMES[$realMime])) {
            throw new \InvalidArgumentException('Data foto selfie bukan gambar yang valid. Gunakan kamera untuk mengambil foto.');
        }

        $ext = self::ALLOWED_BASE64_MIMES[$realMime];
        $lines = ! empty($watermarkLines) ? $watermarkLines : $this->defaultWatermarkLines();

        [$binary, $ext] = $this->processImageBinary(
            $binary,
            $imageInfo,
            $ext,
            $realMime,
            $maxDim,
            $quality,
            $lines
        );

        $filename = now()->format('Ymd_His').'_'.Str::random(16).'.'.$ext;
        $path = trim($directory, '/').'/'.$filename;

        Storage::disk(self::DISK)->put($path, $binary);

        return $path;
    }

    /**
     * Pipeline terpadu: auto-rotate EXIF, resize proporsional (<= $maxDim),
     * stempel watermark profesional di bagian bawah, dan kompresi JPEG.
     *
     * @param  array<int|string, mixed>  $imageInfo
     * @param  array<int, string>  $watermarkLines
     * @return array{0: string, 1: string, 2: string}
     */
    private function processImageBinary(
        string $binary,
        array $imageInfo,
        string $fallbackExt,
        string $fallbackMime,
        int $maxDim,
        int $quality,
        array $watermarkLines,
        int $exifOrientation = 1
    ): array {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return [$binary, $fallbackExt, $fallbackMime];
        }

        $src = @imagecreatefromstring($binary);
        if (! $src) {
            return [$binary, $fallbackExt, $fallbackMime];
        }

        // Perbaiki orientasi foto HP (EXIF) agar watermark selalu tegak di bagian bawah
        $src = $this->applyExifOrientation($src, $exifOrientation);

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);

            return [$binary, $fallbackExt, $fallbackMime];
        }

        $scale = min(1.0, $maxDim / max($srcW, $srcH));
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));

        $dst = imagecreatetruecolor($dstW, $dstH);
        // Latar putih untuk PNG/WebP transparan sebelum dikonversi ke JPEG
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($src);

        // Stempel watermark semi-transparan di sisi bawah (skip bila gambar uji sangat kecil < 60px)
        $cleanLines = array_values(array_filter(array_map(fn ($l) => trim((string) $l), $watermarkLines), fn ($l) => $l !== ''));
        if (! empty($cleanLines) && $dstW >= 60 && $dstH >= 60) {
            $this->drawWatermarkBar($dst, $dstW, $dstH, array_slice($cleanLines, 0, 2));
        }

        ob_start();
        imagejpeg($dst, null, max(50, min(90, $quality)));
        $optimized = ob_get_clean();
        imagedestroy($dst);

        if (is_string($optimized) && strlen($optimized) > 100) {
            return [$optimized, 'jpg', 'image/jpeg'];
        }

        return [$binary, $fallbackExt, $fallbackMime];
    }

    /**
     * Gambar bar watermark semi-transparan gelap di bagian bawah foto dengan teks putih tajam.
     *
     * @param  \GdImage  $img
     * @param  array<int, string>  $lines
     */
    private function drawWatermarkBar($img, int $width, int $height, array $lines): void
    {
        imagealphablending($img, true);

        $boldFont = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $regFont = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        $useTtf = function_exists('imagettftext') && is_file($boldFont) && is_file($regFont);

        $lineCount = count($lines);
        $padX = max(8, (int) round($width * 0.02));
        $padY = max(5, (int) round($height * 0.014));

        if ($useTtf) {
            $primarySize = max(7.0, min(15.0, round($width * 0.021, 1)));
            $secondarySize = max(6.5, min(12.5, round($width * 0.017, 1)));
            $lineGap = max(4, (int) round($primarySize * 0.5));

            $barHeight = (int) ceil($padY * 2 + $primarySize * 1.35 + ($lineCount > 1 ? ($secondarySize * 1.35 + $lineGap) : 0));
            $barTop = max(0, $height - $barHeight);

            $bg = imagecolorallocatealpha($img, 15, 23, 42, 46); // slate-900 ~64% opacity
            imagefilledrectangle($img, 0, $barTop, $width, $height, $bg);

            // Garis aksen tipis di atas bar watermark
            $accent = imagecolorallocatealpha($img, 255, 255, 255, 95);
            imageline($img, 0, $barTop, $width, $barTop, $accent);

            $textWhite = imagecolorallocate($img, 255, 255, 255);
            $textMuted = imagecolorallocate($img, 226, 232, 240);
            $maxTextWidth = max(40, $width - ($padX * 2));

            $line1 = $this->fitTtfText($lines[0], $boldFont, $primarySize, $maxTextWidth);
            $y1 = (int) round($barTop + $padY + $primarySize * 1.05);
            @imagettftext($img, $primarySize, 0, $padX, $y1, $textWhite, $boldFont, $line1);

            if ($lineCount > 1) {
                $line2 = $this->fitTtfText($lines[1], $regFont, $secondarySize, $maxTextWidth);
                $y2 = (int) round($y1 + $lineGap + $secondarySize * 1.05);
                @imagettftext($img, $secondarySize, 0, $padX, $y2, $textMuted, $regFont, $line2);
            }

            return;
        }

        // Fallback bitmap font bawaan GD bila FreeType tidak aktif
        $font = $width >= 480 ? 3 : 2;
        $charH = imagefontheight($font);
        $charW = imagefontwidth($font);
        $barHeight = $padY * 2 + ($charH * $lineCount) + ($lineCount > 1 ? 3 : 0);
        $barTop = max(0, $height - $barHeight);

        $bg = imagecolorallocatealpha($img, 15, 23, 42, 46);
        imagefilledrectangle($img, 0, $barTop, $width, $height, $bg);

        $white = imagecolorallocate($img, 255, 255, 255);
        $maxChars = max(10, (int) floor(($width - ($padX * 2)) / max(1, $charW)));

        foreach ($lines as $idx => $line) {
            $ascii = Str::ascii($line);
            $trimmed = mb_strlen($ascii) > $maxChars ? mb_substr($ascii, 0, $maxChars - 3).'...' : $ascii;
            imagestring($img, $font, $padX, $barTop + $padY + ($idx * ($charH + 3)), $trimmed, $white);
        }
    }

    private function fitTtfText(string $text, string $fontPath, float $size, int $maxWidth): string
    {
        if (! function_exists('imagettfbbox')) {
            return $text;
        }

        $bbox = @imagettfbbox($size, 0, $fontPath, $text);
        if (! is_array($bbox) || abs($bbox[2] - $bbox[0]) <= $maxWidth) {
            return $text;
        }

        $trimmed = $text;
        while (mb_strlen($trimmed) > 8) {
            $trimmed = mb_substr($trimmed, 0, -2);
            $candidate = rtrim($trimmed).'…';
            $box = @imagettfbbox($size, 0, $fontPath, $candidate);
            if (is_array($box) && abs($box[2] - $box[0]) <= $maxWidth) {
                return $candidate;
            }
        }

        return $trimmed;
    }

    private function readExifOrientation(string $path): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
    }

    /**
     * @param  \GdImage  $img
     * @return \GdImage
     */
    private function applyExifOrientation($img, int $orientation)
    {
        if (! function_exists('imagerotate')) {
            return $img;
        }

        return match ($orientation) {
            3 => imagerotate($img, 180, 0) ?: $img,
            6 => imagerotate($img, -90, 0) ?: $img,
            8 => imagerotate($img, 90, 0) ?: $img,
            default => $img,
        };
    }

    /**
     * @return array<int, string>
     */
    private function defaultWatermarkLines(): array
    {
        $appName = (string) AppSetting::getValue('app_name', 'SiPKL');
        $schoolName = (string) AppSetting::getValue('school_name', '');
        $line1 = $schoolName !== '' ? "{$appName} • {$schoolName}" : $appName;

        return [
            $line1,
            now()->locale('id')->translatedFormat('d M Y, H:i').' WIB',
        ];
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function response(string $path, ?string $downloadName = null, bool $inline = true): StreamedResponse
    {
        if (! Storage::disk(self::DISK)->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $mime = Storage::disk(self::DISK)->mimeType($path) ?: 'application/octet-stream';
        $safeInline = $inline && in_array($mime, self::ALLOWED_INLINE_MIMES, true);
        $dispositionType = $safeInline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT;

        $filename = $this->sanitizeFilename($downloadName ?: basename($path));
        $asciiFallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'file';

        return Storage::disk(self::DISK)->response($path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => HeaderUtils::makeDisposition($dispositionType, $filename, $asciiFallback),
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function sanitizeFilename(string $filename): string
    {
        $clean = str_replace(["\r", "\n", "\0", '/', '\\'], '_', trim($filename));

        return $clean !== '' ? mb_substr($clean, 0, 200) : 'berkas';
    }
}
