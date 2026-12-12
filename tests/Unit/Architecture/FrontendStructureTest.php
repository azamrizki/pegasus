<?php

/**
 * Guards the folder rule of the `svelte-style` skill: `resources/frontend/components` holds only Svelte components and
 * their `index.ts` barrels. A component's logic (contexts, state, composables, helpers) lives under the same path in
 * `resources/frontend/lib`, its types under `resources/frontend/types/components`. Every component is exported by the
 * nearest barrel above it under its own file name, so importing the file and importing the barrel name the same thing.
 */

/**
 * Every file under resources/frontend/components, relative to that folder.
 *
 * @return list<string>
 */
function frontendComponentFiles(): array
{
    $directory = dirname(__DIR__, 3).'/resources/frontend/components';
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    $files = [];

    foreach ($iterator as $file) {
        if ($file instanceof SplFileInfo && $file->isFile()) {
            $files[] = str_replace($directory.'/', '', $file->getPathname());
        }
    }

    sort($files);

    return $files;
}

it('keeps only Svelte components and barrels in the components folder', function () {
    $strays = array_values(array_filter(
        frontendComponentFiles(),
        fn (string $file): bool => ! str_ends_with($file, '.svelte') && basename($file) !== 'index.ts',
    ));

    expect($strays)->toBe([]);
});

it('exports every component from the nearest barrel under its file name', function () {
    $directory = dirname(__DIR__, 3).'/resources/frontend/components';
    $missing = [];

    foreach (frontendComponentFiles() as $file) {
        if (! str_ends_with($file, '.svelte')) {
            continue;
        }

        $folder = dirname($file);

        while ($folder !== '.' && ! is_file($directory.'/'.$folder.'/index.ts')) {
            $folder = dirname($folder);
        }

        $barrel = $folder === '.' ? null : $directory.'/'.$folder.'/index.ts';
        $name = basename($file, '.svelte');
        $path = './'.substr($file, strlen($folder) + 1);
        $line = sprintf("export { default as %s } from '%s';", $name, $path);

        if ($barrel === null || ! str_contains((string) file_get_contents($barrel), $line)) {
            $missing[] = $file;
        }
    }

    expect($missing)->toBe([]);
});
