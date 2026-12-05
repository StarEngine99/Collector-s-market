<?php

namespace App\Support;

final class ImageFingerprint
{
    private const SIZE = 16;

    /**
     * @return array{colors: list<int>, edges: list<int>}|null
     */
    public static function fromImage(string $imageData): ?array
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $source = @imagecreatefromstring($imageData);
        if ($source === false) {
            return null;
        }

        $thumbnail = imagecreatetruecolor(self::SIZE, self::SIZE);
        if ($thumbnail === false) {
            imagedestroy($source);

            return null;
        }

        imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 255, 255, 255));
        imagealphablending($thumbnail, true);

        if (! imagecopyresampled(
            $thumbnail,
            $source,
            0,
            0,
            0,
            0,
            self::SIZE,
            self::SIZE,
            imagesx($source),
            imagesy($source)
        )) {
            imagedestroy($source);
            imagedestroy($thumbnail);

            return null;
        }

        $colors = [];
        $luminance = [];

        for ($y = 0; $y < self::SIZE; $y++) {
            for ($x = 0; $x < self::SIZE; $x++) {
                $rgb = imagecolorat($thumbnail, $x, $y);
                $red = ($rgb >> 16) & 0xFF;
                $green = ($rgb >> 8) & 0xFF;
                $blue = $rgb & 0xFF;

                $colors[] = $red;
                $colors[] = $green;
                $colors[] = $blue;
                $luminance[] = (int) round(.299 * $red + .587 * $green + .114 * $blue);
            }
        }

        $edges = [];
        for ($y = 0; $y < self::SIZE; $y++) {
            for ($x = 0; $x < self::SIZE; $x++) {
                $index = $y * self::SIZE + $x;
                if ($x + 1 < self::SIZE) {
                    $edges[] = abs($luminance[$index] - $luminance[$index + 1]);
                }
                if ($y + 1 < self::SIZE) {
                    $edges[] = abs($luminance[$index] - $luminance[$index + self::SIZE]);
                }
            }
        }

        imagedestroy($source);
        imagedestroy($thumbnail);

        return ['colors' => $colors, 'edges' => $edges];
    }

    /**
     * @param array{colors: list<int>, edges: list<int>} $first
     * @param array{colors: list<int>, edges: list<int>} $second
     */
    public static function similarity(array $first, array $second): float
    {
        $colorDifference = self::meanAbsoluteDifference($first['colors'] ?? [], $second['colors'] ?? []);
        $edgeDifference = self::meanAbsoluteDifference($first['edges'] ?? [], $second['edges'] ?? []);

        if ($colorDifference === null || $edgeDifference === null) {
            return 0.0;
        }

        $difference = $colorDifference * .65 + $edgeDifference * .35;

        return round(max(0.0, 100.0 - ($difference / 255.0 * 100.0)), 2);
    }

    /**
     * @param list<int> $first
     * @param list<int> $second
     */
    private static function meanAbsoluteDifference(array $first, array $second): ?float
    {
        if ($first === [] || count($first) !== count($second)) {
            return null;
        }

        $difference = 0;
        foreach ($first as $index => $value) {
            $difference += abs($value - $second[$index]);
        }

        return $difference / count($first);
    }
}
