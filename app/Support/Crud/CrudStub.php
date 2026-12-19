<?php

namespace App\Support\Crud;

use InvalidArgumentException;

/**
 * Fills the `make:crud` templates under `stubs/crud`.
 *
 * A line holding only `{{#flag}}` or `{{^flag}}` opens a block kept when the flag is true (`#`) or false
 * (`^`); `{{/flag}}` closes it; blocks nest. `{{ key }}` is replaced by its value. A placeholder alone on its
 * line takes a multi-line value, every line indented like the placeholder, and an empty value removes the
 * line. An unknown flag or placeholder throws, so a typo in a stub never reaches a generated file.
 */
final class CrudStub
{
    /**
     * The filled template.
     *
     * @param  array<string, bool>  $flags
     * @param  array<string, string>  $values
     *
     * @throws InvalidArgumentException
     */
    public static function render(string $stub, array $flags, array $values): string
    {
        $output = [];
        $stack = [];

        foreach (explode("\n", $stub) as $line) {
            $trimmed = trim($line);

            if (preg_match('/^\{\{([#^])(\w+)\}\}$/', $trimmed, $open) === 1) {
                $stack[] = [$open[2], $open[1] === '#' ? self::flag($flags, $open[2]) : ! self::flag($flags, $open[2])];

                continue;
            }

            if (preg_match('/^\{\{\/(\w+)\}\}$/', $trimmed, $close) === 1) {
                $block = array_pop($stack);

                if ($block === null || $block[0] !== $close[1]) {
                    throw new InvalidArgumentException("Unbalanced stub block [{$close[1]}].");
                }

                continue;
            }

            if (in_array(false, array_column($stack, 1), true)) {
                continue;
            }

            if (preg_match('/^(\s*)\{\{\s*(\w+)\s*\}\}$/', $line, $alone) === 1) {
                $value = self::value($values, $alone[2]);

                if ($value === '') {
                    continue;
                }

                foreach (explode("\n", $value) as $valueLine) {
                    $output[] = $valueLine === '' ? '' : $alone[1].$valueLine;
                }

                continue;
            }

            $output[] = (string) preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/', fn (array $match): string => self::value($values, $match[1]), $line);
        }

        if ($stack !== []) {
            throw new InvalidArgumentException('Unclosed stub block ['.$stack[array_key_last($stack)][0].'].');
        }

        return implode("\n", $output);
    }

    /**
     * Sort the first run of `use` imports of a PHP file the way Pint's `ordered_imports` does, so a class
     * name that sorts differently from the stub's sample keeps the file formatted.
     */
    public static function sortImports(string $php): string
    {
        $lines = explode("\n", $php);
        $start = null;
        $end = null;

        foreach ($lines as $index => $line) {
            $isImport = preg_match('/^use [\w\\\\]+;$/', $line) === 1;

            if ($isImport && $start === null) {
                $start = $index;
            }

            if ($start !== null && ! $isImport) {
                $end = $index;

                break;
            }
        }

        if ($start === null || $end === null) {
            return $php;
        }

        $imports = array_slice($lines, $start, $end - $start);
        usort($imports, fn (string $a, string $b): int => strcasecmp(str_replace('\\', ' ', $a), str_replace('\\', ' ', $b)));
        array_splice($lines, $start, $end - $start, $imports);

        return implode("\n", $lines);
    }

    /**
     * A flag the stub uses.
     *
     * @param  array<string, bool>  $flags
     *
     * @throws InvalidArgumentException
     */
    private static function flag(array $flags, string $name): bool
    {
        if (! array_key_exists($name, $flags)) {
            throw new InvalidArgumentException("Unknown stub flag [{$name}].");
        }

        return $flags[$name];
    }

    /**
     * A placeholder value the stub uses.
     *
     * @param  array<string, string>  $values
     *
     * @throws InvalidArgumentException
     */
    private static function value(array $values, string $name): string
    {
        if (! array_key_exists($name, $values)) {
            throw new InvalidArgumentException("Unknown stub placeholder [{$name}].");
        }

        return $values[$name];
    }
}
