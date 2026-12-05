<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class SignatureImage
{
    public static function png(string $value): string
    {
        $prefix = 'data:image/png;base64,';
        $decoded = str_starts_with($value, $prefix) ? base64_decode(substr($value, strlen($prefix)), true) : false;
        $details = $decoded ? @getimagesizefromstring($decoded) : false;

        if (! $details || $details[2] !== IMAGETYPE_PNG || $details[0] !== 720 || $details[1] !== 240) {
            self::invalidSignature();
        }

        $image = @imagecreatefromstring($decoded);
        if (! $image) {
            self::invalidSignature();
        }

        $sample = imagescale($image, 180, 60);
        $colors = imagecolorstotal($sample);
        $ink = 0;
        for ($y = 0; $y < 60; $y++) {
            for ($x = 0; $x < 180; $x++) {
                $pixel = imagecolorat($sample, $x, $y);
                $color = $colors ? imagecolorsforindex($sample, $pixel) : [
                    'alpha' => ($pixel >> 24) & 127,
                    'red' => ($pixel >> 16) & 255,
                    'green' => ($pixel >> 8) & 255,
                    'blue' => $pixel & 255,
                ];
                if ($color['alpha'] < 64 && max($color['red'], $color['green'], $color['blue']) < 180) {
                    $ink++;
                }
            }
        }

        if ($ink < 8 || $ink > 5400) {
            self::invalidSignature();
        }

        imagesavealpha($image, true);
        ob_start();
        imagepng($image);
        return ob_get_clean();
    }

    private static function invalidSignature(): never
    {
        throw ValidationException::withMessages(['signature' => __('consultancy_engagement.signature_error')]);
    }
}
