<?php

use Database\Seeders\Support\PlaceholderPhoto;

test('it draws a JPEG of the asked size', function (int $width, int $height) {
    $jpeg = (new PlaceholderPhoto())->jpeg($width, $height, variant: 0);

    [$photoWidth, $photoHeight, $type] = getimagesizefromstring($jpeg);

    expect($type)->toBe(IMAGETYPE_JPEG)
        ->and($photoWidth)->toBe($width)
        ->and($photoHeight)->toBe($height);
})->with([
    'the smallest size the apartment form accepts' => [800, 600],
    'the size the seeder uses' => [1200, 800],
    'a portrait photo' => [600, 900],
    'a single pixel' => [1, 1],
]);

test('it draws a different photo for each variant', function () {
    $placeholderPhoto = new PlaceholderPhoto();

    $photos = array_map(
        fn (int $variant): string => $placeholderPhoto->jpeg(1200, 800, $variant),
        range(0, 4),
    );

    expect(array_unique($photos))->toHaveCount(5);
});

test('it draws the same photo again for the same variant', function () {
    $placeholderPhoto = new PlaceholderPhoto();

    expect($placeholderPhoto->jpeg(1200, 800, variant: 3))
        ->toBe($placeholderPhoto->jpeg(1200, 800, variant: 3));
});
