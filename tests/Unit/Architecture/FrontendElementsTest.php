<?php

/**
 * Guards the element rule of the `forms` skill: pages, layouts, app components and module views build every input with
 * the form kit's elements (`@/frontend/components/form`), never with a raw `<input>` / `<select>` / `<textarea>` or the
 * kit's internal primitives under `components/form/controls`. The Showcase module obeys it too (its examples are the
 * code developers copy), the ui component examples (`views/ui`) and the blocks (`views/blocks`) included.
 */

/**
 * Every Svelte and TypeScript file the rule covers, relative to the project root.
 *
 * @return list<string>
 */
function frontendElementsFiles(): array
{
    $root = dirname(__DIR__, 3);
    $directories = [
        $root.'/resources/frontend/pages',
        $root.'/resources/frontend/layouts',
        $root.'/resources/frontend/components/page',
        ...glob($root.'/modules/*/views', GLOB_ONLYDIR) ?: [],
    ];
    $files = [];

    foreach ($directories as $directory) {
        if (! is_dir($directory)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if (! $file instanceof SplFileInfo || ! in_array($file->getExtension(), ['svelte', 'ts'], true)) {
                continue;
            }

            $files[] = str_replace($root.'/', '', $file->getPathname());
        }
    }

    sort($files);

    return $files;
}

it('builds every input with the form kit elements', function () {
    $root = dirname(__DIR__, 3);
    $patterns = [
        '<input' => '/<input\b/i',
        '<select' => '/<select\b/i',
        '<textarea' => '/<textarea\b/i',
        'components/form/controls import' => '/from\s+[\'"][^\'"]*components\/form\/controls\b/',
    ];
    $violations = [];

    foreach (frontendElementsFiles() as $file) {
        foreach (explode("\n", (string) file_get_contents($root.'/'.$file)) as $index => $line) {
            foreach ($patterns as $label => $pattern) {
                if (preg_match($pattern, $line) === 1) {
                    $violations[] = sprintf('%s:%d %s', $file, $index + 1, $label);
                }
            }
        }
    }

    expect($violations)->toBe([]);
});
