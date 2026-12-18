<?php

namespace Database\Seeders\Support;

use GdImage;

/**
 * Draws a placeholder apartment photo with GD: a sky gradient, a sun, the ground and a small house.
 * The variant picks the colours, so the sample apartments do not all look the same;
 * the same variant always gives the same photo.
 */
class PlaceholderPhoto
{
    /**
     * The colour sets, as RGB: sky top, sky bottom, ground, walls, roof.
     *
     * @var list<array{sky_top: array{int, int, int}, sky_bottom: array{int, int, int}, ground: array{int, int, int}, walls: array{int, int, int}, roof: array{int, int, int}}>
     */
    private const array PALETTES = [
        ['sky_top' => [56, 132, 214], 'sky_bottom' => [186, 222, 250], 'ground' => [104, 168, 92], 'walls' => [244, 236, 220], 'roof' => [178, 62, 52]],
        ['sky_top' => [242, 120, 75], 'sky_bottom' => [253, 214, 160], 'ground' => [140, 122, 82], 'walls' => [250, 246, 238], 'roof' => [82, 70, 96]],
        ['sky_top' => [36, 48, 94], 'sky_bottom' => [118, 104, 168], 'ground' => [52, 84, 70], 'walls' => [226, 214, 190], 'roof' => [64, 44, 40]],
        ['sky_top' => [94, 186, 196], 'sky_bottom' => [214, 242, 236], 'ground' => [222, 200, 150], 'walls' => [255, 255, 255], 'roof' => [40, 108, 150]],
        ['sky_top' => [150, 170, 190], 'sky_bottom' => [226, 232, 238], 'ground' => [86, 128, 96], 'walls' => [212, 184, 150], 'roof' => [92, 96, 104]],
        ['sky_top' => [232, 98, 132], 'sky_bottom' => [252, 206, 186], 'ground' => [118, 150, 88], 'walls' => [248, 232, 210], 'roof' => [120, 54, 76]],
    ];

    /**
     * The JPEG quality, from 0 to 100.
     */
    private const int JPEG_QUALITY = 85;

    /**
     * Get the JPEG bytes of a placeholder photo of $width × $height pixels.
     */
    public function jpeg(int $width, int $height, int $variant): string
    {
        $palette = self::PALETTES[$variant % count(self::PALETTES)];
        $image = imagecreatetruecolor($width, $height);

        $this->drawSky($image, $width, $height, $palette['sky_top'], $palette['sky_bottom']);
        $this->drawSun($image, $width, $height);
        imagefilledrectangle($image, 0, (int) ($height * 0.72), $width, $height, $this->color($image, $palette['ground']));
        $this->drawHouse($image, $width, $height, $palette['walls'], $palette['roof']);

        ob_start();
        imagejpeg($image, null, self::JPEG_QUALITY);

        return (string) ob_get_clean();
    }

    /**
     * Fill the image with a vertical gradient, from $top to $bottom.
     *
     * @param  array{int, int, int}  $top
     * @param  array{int, int, int}  $bottom
     */
    private function drawSky(GdImage $image, int $width, int $height, array $top, array $bottom): void
    {
        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);
            $color = array_map(
                fn (int $start, int $end): int => (int) round($start + ($end - $start) * $ratio),
                $top,
                $bottom,
            );

            imageline($image, 0, $y, $width, $y, $this->color($image, $color));
        }
    }

    /**
     * Draw a pale sun in the top right corner.
     */
    private function drawSun(GdImage $image, int $width, int $height): void
    {
        $diameter = (int) (min($width, $height) * 0.16);

        imagefilledellipse($image, (int) ($width * 0.8), (int) ($height * 0.22), $diameter, $diameter, $this->color($image, [255, 244, 214]));
    }

    /**
     * Draw a house standing on the ground: walls, roof, door and two windows.
     *
     * @param  array{int, int, int}  $walls
     * @param  array{int, int, int}  $roof
     */
    private function drawHouse(GdImage $image, int $width, int $height, array $walls, array $roof): void
    {
        $left = (int) ($width * 0.32);
        $right = (int) ($width * 0.68);
        $top = (int) ($height * 0.48);
        $bottom = (int) ($height * 0.8);
        $houseWidth = $right - $left;
        $wallHeight = $bottom - $top;

        imagefilledrectangle($image, $left, $top, $right, $bottom, $this->color($image, $walls));
        imagefilledpolygon($image, [
            $left - (int) ($houseWidth * 0.08), $top,
            (int) (($left + $right) / 2), (int) ($height * 0.26),
            $right + (int) ($houseWidth * 0.08), $top,
        ], $this->color($image, $roof));

        $dark = $this->color($image, array_map(fn (int $channel): int => (int) ($channel * 0.45), $roof));
        $glass = $this->color($image, [196, 226, 246]);

        $doorLeft = $left + (int) ($houseWidth * 0.42);
        imagefilledrectangle($image, $doorLeft, $top + (int) ($wallHeight * 0.4), $doorLeft + (int) ($houseWidth * 0.16), $bottom, $dark);

        foreach ([0.1, 0.7] as $windowOffset) {
            $windowLeft = $left + (int) ($houseWidth * $windowOffset);
            imagefilledrectangle(
                $image,
                $windowLeft,
                $top + (int) ($wallHeight * 0.25),
                $windowLeft + (int) ($houseWidth * 0.2),
                $top + (int) ($wallHeight * 0.55),
                $glass,
            );
        }
    }

    /**
     * Get the GD colour of an RGB triple.
     *
     * @param  array{int, int, int}  $rgb
     */
    private function color(GdImage $image, array $rgb): int
    {
        return (int) imagecolorallocate($image, ...$rgb);
    }
}
