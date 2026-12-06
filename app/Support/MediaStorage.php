<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorage
{
    /**
     * Simpan berkas terunggah (JPG/PNG/PDF <= 2 MB) ke disk privat `local`.
     * Gambar JPEG/PNG yang sangat besar diperkecil ke maks 1600px untuk efisiensi ruang.
     */
    public static function storePrivate(UploadedFile $file, string $directory): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $filename = Str::uuid()->toString().'.'.$ext;
        $relativePath = trim($directory, '/').'/'.$filename;

        if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && function_exists('imagecreatefromstring')) {
            $raw = file_get_contents($file->getRealPath());
            if ($raw !== false) {
                $img = @imagecreatefromstring($raw);
                if ($img !== false) {
                    $w = imagesx($img);
                    $h = imagesy($img);
                    $max = 1600;
                    if ($w > $max || $h > $max) {
                        $ratio = min($max / $w, $max / $h);
                        $nw = max(1, (int) round($w * $ratio));
                        $nh = max(1, (int) round($h * $ratio));
                        $dst = imagecreatetruecolor($nw, $nh);
                        if ($ext === 'png') {
                            imagealphablending($dst, false);
                            imagesavealpha($dst, true);
                        }
                        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                        ob_start();
                        if ($ext === 'png') {
                            imagepng($dst, null, 6);
                        } else {
                            imagejpeg($dst, null, 82);
                        }
                        $compressed = ob_get_clean();
                        imagedestroy($dst);
                        imagedestroy($img);
                        if (is_string($compressed) && $compressed !== '') {
                            Storage::disk('local')->put($relativePath, $compressed);

                            return $relativePath;
                        }
                    } else {
                        imagedestroy($img);
                    }
                }
            }
        }

        Storage::disk('local')->putFileAs(trim($directory, '/'), $file, $filename);

        return $relativePath;
    }
}
