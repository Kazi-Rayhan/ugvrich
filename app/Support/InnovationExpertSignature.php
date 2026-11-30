<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class InnovationExpertSignature
{
    public static function png(string $signature): string
    {
        $prefix = 'data:image/png;base64,';
        $bytes = str_starts_with($signature, $prefix) ? base64_decode(substr($signature, strlen($prefix)), true) : false;
        $size = $bytes ? @getimagesizefromstring($bytes) : false;
        $image = $size && $size[0] === 720 && $size[1] === 240 && $size[2] === IMAGETYPE_PNG
            ? @imagecreatefromstring($bytes)
            : false;
        if (! $image) {
            self::invalid();
        }

        // Use a white background so transparent pixels cannot count as ink.
        $sample = imagecreatetruecolor(180, 60);
        imagefill($sample, 0, 0, imagecolorallocate($sample, 255, 255, 255));
        imagecopyresampled($sample, $image, 0, 0, 0, 0, 180, 60, 720, 240);
        $ink = 0;
        for ($y = 0; $y < 60; $y++) {
            for ($x = 0; $x < 180; $x++) {
                $pixel = imagecolorat($sample, $x, $y);
                if (max(($pixel >> 16) & 255, ($pixel >> 8) & 255, $pixel & 255) < 180) {
                    $ink++;
                }
            }
        }
        if ($ink < 8 || $ink > 5400) {
            self::invalid();
        }

        imagesavealpha($image, true);
        ob_start();
        imagepng($image);

        return ob_get_clean();
    }

    private static function invalid(): never
    {
        throw ValidationException::withMessages(['signature' => __('innovation_expert.signature_error')]);
    }
}
