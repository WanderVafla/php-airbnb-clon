<?php

use Illuminate\Support\Facades\Lang;

/**
 * Get every translation key written in full in the views and the PHP code of the app,
 * such as __('apartments.created') or trans_choice('apartments.index.results', …).
 * A key built at run time ('apartments.scope.'.$scope->value) is not written in full, so it is skipped.
 *
 * @return array<string, array{string, string}>
 */
function translationKeysInTheApp(): array
{
    $root = dirname(__DIR__, 2);
    $keys = [];

    foreach (['app', 'resources/views'] as $directory) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$directory}", FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if (! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }

            preg_match_all("/(?:__|trans_choice)\\(\\s*'([a-z_]+\\.[a-z0-9_.]+)'\\s*[,)]/", file_get_contents($file->getPathname()), $matches);

            foreach ($matches[1] as $key) {
                $keys[$key] = [$key, str_replace("{$root}/", '', $file->getPathname())];
            }
        }
    }

    ksort($keys);

    return $keys;
}

test('every translation key used in the app exists in lang/en', function (string $key, string $file) {
    expect(Lang::has($key, 'en', false))->toBeTrue("{$file} uses the missing key [{$key}]");
})->with(translationKeysInTheApp());

test('the scan finds the keys of the app', function () {
    expect(translationKeysInTheApp())
        ->toHaveKey('apartments.created')
        ->toHaveKey('errors.not_found.heading')
        ->not->toHaveKey('apartments.scope.');
});
