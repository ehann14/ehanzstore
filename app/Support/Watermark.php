<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Menempelkan logo EHANZSTORE ke foto akun saat diunggah.
 *
 * - 1 logo di pojok kanan bawah (cukup jelas, tapi tidak menutupi isi foto)
 * - 1 logo besar transparan di tengah (supaya tidak bisa dihilangkan dengan crop)
 *
 * Kalau ekstensi GD tidak aktif atau terjadi error, foto asli tetap disimpan
 * (upload tidak pernah gagal gara-gara watermark).
 */
class Watermark
{
    /** Opacity logo pojok & logo tengah (0-100). */
    private const CORNER_OPACITY = 70;
    private const CENTER_OPACITY = 16;

    /** Lebar logo relatif terhadap sisi terpendek foto. */
    private const CORNER_RATIO = 0.17;
    private const CENTER_RATIO = 0.42;

    // Hemat bandwidth: 78 nyaris tak terlihat bedanya dari 86 tapi file ~30% lebih kecil.
    // Dipakai hanya bila server tidak mendukung WebP (cadangan JPEG).
    private const JPEG_QUALITY = 78;

    // Kualitas WebP: 80 setara JPEG ~85 tapi file lebih kecil.
    private const WEBP_QUALITY = 80;

    /** Sisi terpanjang maksimal (px). Foto HP 4000 px tidak perlu dikirim utuh ke pembeli. */
    private const MAX_SIDE = 1600;

    /**
     * Simpan foto ke disk "uploads" (public_html/uploads/...) dengan watermark.
     * Semua foto (JPG/PNG/WebP) otomatis dikonversi ke WebP.
     * Mengembalikan path relatif (contoh: accounts/abc123.webp) yang disimpan di database.
     * Melempar RuntimeException jika file gagal ditulis, supaya tidak ada baris
     * database yang menunjuk ke file yang tidak ada.
     */
    public static function store(UploadedFile $file, string $dir = 'accounts'): string
    {
        $logo = public_path('images/logo.png');

        if (! extension_loaded('gd') || ! is_file($logo)) {
            return Uploads::store($file, $dir);
        }

        try {
            $out = self::apply($file->getRealPath(), $logo);

            if ($out !== null) {
                $path = $dir . '/' . Str::random(40) . '.' . $out['ext'];
                Uploads::put($path, $out['data']);

                return $path;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return Uploads::store($file, $dir);
    }

    /**
     * Mengembalikan gambar yang sudah diberi watermark (WebP, atau JPEG bila server
     * tidak mendukung WebP), atau null kalau gagal.
     *
     * @return array{data:string,ext:string}|null
     */
    public static function apply(string $sourcePath, string $logoPath): ?array
    {
        $src = self::load($sourcePath);
        if (! $src) {
            return null;
        }

        // imagecreatefromstring membaca format apa pun (logo.png di project ini sebenarnya JPEG)
        $raw  = @file_get_contents($logoPath);
        $logo = $raw ? @imagecreatefromstring($raw) : false;
        if (! $logo) {
            imagedestroy($src);
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);

        // Perkecil dulu sebelum diberi watermark (lebih cepat & file lebih ringan).
        if (max($w, $h) > self::MAX_SIDE) {
            $scale  = self::MAX_SIDE / max($w, $h);
            $nw     = max(1, (int) round($w * $scale));
            $nh     = max(1, (int) round($h * $scale));
            $scaled = imagecreatetruecolor($nw, $nh);
            imagefill($scaled, 0, 0, imagecolorallocate($scaled, 255, 255, 255));
            imagecopyresampled($scaled, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $scaled;
            $w   = $nw;
            $h   = $nh;
        }

        $short = min($w, $h);

        // Foto PNG transparan -> latar putih supaya hasil akhirnya konsisten
        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);
        imagedestroy($src);

        // Logo pojok kanan bawah
        $size   = max(48, (int) round($short * self::CORNER_RATIO));
        $margin = max(8, (int) round($short * 0.025));
        self::overlay($canvas, $logo, $w - $size - $margin, $h - $size - $margin, $size, self::CORNER_OPACITY);

        // Logo tengah transparan
        $big = (int) round($short * self::CENTER_RATIO);
        self::overlay($canvas, $logo, (int) round(($w - $big) / 2), (int) round(($h - $big) / 2), $big, self::CENTER_OPACITY);

        imagedestroy($logo);

        $useWebp = function_exists('imagewebp');

        ob_start();
        if ($useWebp) {
            imagewebp($canvas, null, self::WEBP_QUALITY);
        } else {
            imageinterlace($canvas, true);
            imagejpeg($canvas, null, self::JPEG_QUALITY);
        }
        $out = ob_get_clean();
        imagedestroy($canvas);

        return $out !== false && $out !== ''
            ? ['data' => $out, 'ext' => $useWebp ? 'webp' : 'jpg']
            : null;
    }

    private static function load(string $path)
    {
        $info = @getimagesize($path);
        if (! $info) {
            return null;
        }

        switch ($info[2]) {
            case IMAGETYPE_JPEG:
                $img = @imagecreatefromjpeg($path);
                // Hormati orientasi EXIF dari kamera HP
                if ($img && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($path);
                    $o    = $exif['Orientation'] ?? 1;
                    $img  = match ($o) {
                        3 => imagerotate($img, 180, 0),
                        6 => imagerotate($img, -90, 0),
                        8 => imagerotate($img, 90, 0),
                        default => $img,
                    };
                }
                return $img ?: null;
            case IMAGETYPE_PNG:
                return @imagecreatefrompng($path) ?: null;
            case IMAGETYPE_WEBP:
                return function_exists('imagecreatefromwebp') ? (@imagecreatefromwebp($path) ?: null) : null;
        }

        return null;
    }

    /** Tempel logo (di-resize ke $size px persegi) dengan opacity tertentu. */
    private static function overlay($dst, $logo, int $x, int $y, int $size, int $opacity): void
    {
        $tmp = imagecreatetruecolor($size, $size);
        imagealphablending($tmp, false);
        imagesavealpha($tmp, true);
        imagefill($tmp, 0, 0, imagecolorallocatealpha($tmp, 0, 0, 0, 127));
        imagecopyresampled($tmp, $logo, 0, 0, 0, 0, $size, $size, imagesx($logo), imagesy($logo));

        // imagecopymerge tidak peduli alpha PNG, tapi logo ini berlatar solid sehingga aman
        imagecopymerge($dst, $tmp, $x, $y, 0, 0, $size, $size, $opacity);
        imagedestroy($tmp);
    }
}