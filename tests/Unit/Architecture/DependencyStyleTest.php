<?php

/**
 * Guards the dependency conventions of `.agents/skills/code-style/content/php.md`: a constructor-injected
 * dependency is named after its type as imported (`CacheRepository $cacheRepository`), and a call
 * through it breaks the line after the property (`$this->cacheRepository` then `->get()`).
 * Promoted `public` properties carry data (events, value objects) and are not dependencies.
 */

/**
 * Every PHP class file of the application and its modules.
 *
 * @return list<string>
 */
function dependencyStyleFiles(): array
{
    $root = dirname(__DIR__, 3);
    $files = [];

    foreach ([$root.'/app', ...glob($root.'/modules/*/app', GLOB_ONLYDIR) ?: []] as $directory) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }

    sort($files);

    return $files;
}

/**
 * The class declared in a file and its imports keyed by FQCN, valued by the name the file uses.
 *
 * @return array{class: class-string|null, imports: array<string, string>}
 */
function dependencyStyleDeclarations(string $source): array
{
    preg_match('/^namespace\s+([^;]+);/m', $source, $namespace);
    preg_match('/^(?:final\s+|abstract\s+|readonly\s+)*(?:class|trait|enum)\s+(\w+)/m', $source, $class);
    preg_match_all('/^use\s+([\w\\\\]+)(?:\s+as\s+(\w+))?;/m', $source, $uses, PREG_SET_ORDER);

    $imports = [];

    foreach ($uses as $use) {
        $imports[$use[1]] = ($use[2] ?? '') !== '' ? $use[2] : substr(strrchr('\\'.$use[1], '\\') ?: '', 1);
    }

    $fqcn = isset($namespace[1], $class[1]) ? $namespace[1].'\\'.$class[1] : null;

    return ['class' => $fqcn !== null && class_exists($fqcn) ? $fqcn : null, 'imports' => $imports];
}

/**
 * The promoted, non-public constructor parameters of a class: name => short type name as used in the file.
 *
 * @param  class-string  $class
 * @param  array<string, string>  $imports
 * @return array<string, string>
 */
function dependencyStyleDependencies(string $class, array $imports): array
{
    $constructor = (new ReflectionClass($class))->getConstructor();

    if ($constructor === null || $constructor->getDeclaringClass()->getName() !== $class) {
        return [];
    }

    $dependencies = [];

    foreach ($constructor->getParameters() as $parameter) {
        $type = $parameter->getType();
        $property = $parameter->isPromoted() ? new ReflectionProperty($class, $parameter->getName()) : null;

        if ($property === null || $property->isPublic() || ! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
            continue;
        }

        $dependencies[$parameter->getName()] = $imports[$type->getName()] ?? substr(strrchr('\\'.$type->getName(), '\\') ?: '', 1);
    }

    return $dependencies;
}

it('names every injected dependency after its type', function () {
    $violations = [];

    foreach (dependencyStyleFiles() as $file) {
        $declarations = dependencyStyleDeclarations((string) file_get_contents($file));

        if ($declarations['class'] === null) {
            continue;
        }

        foreach (dependencyStyleDependencies($declarations['class'], $declarations['imports']) as $name => $type) {
            if ($name !== lcfirst($type)) {
                $violations[] = sprintf('%s: $%s should be $%s', $declarations['class'], $name, lcfirst($type));
            }
        }
    }

    expect($violations)->toBe([]);
});

it('breaks the line between an injected dependency and the call made through it', function () {
    $violations = [];

    foreach (dependencyStyleFiles() as $file) {
        $source = (string) file_get_contents($file);
        $declarations = dependencyStyleDeclarations($source);

        if ($declarations['class'] === null) {
            continue;
        }

        foreach (array_keys(dependencyStyleDependencies($declarations['class'], $declarations['imports'])) as $name) {
            foreach (explode("\n", $source) as $index => $line) {
                if (preg_match('/\$this->'.$name.'\??->/', $line) === 1) {
                    $violations[] = sprintf('%s:%d $this->%s', str_replace(dirname(__DIR__, 3).'/', '', $file), $index + 1, $name);
                }
            }
        }
    }

    expect($violations)->toBe([]);
});
