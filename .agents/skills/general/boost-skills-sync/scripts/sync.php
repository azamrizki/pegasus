<?php

/**
 * Reconciles the Boost skills this project took over with what the installed packages ship now.
 *
 *   php .agents/skills/general/boost-skills-sync/scripts/sync.php status
 *   php .agents/skills/general/boost-skills-sync/scripts/sync.php merge
 *
 * Three trees per skill: `upstream/<name>` (the pristine copy from the last sync, the merge base),
 * `.agents/skills/<group>/<name>` (ours, with project edits) and a fresh export rendered by Boost's own
 * SkillComposer and SkillWriter (what the packages ship today). `merge` runs `git merge-file` per file.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Collection;
use Laravel\Boost\Install\Agents\OpenCode;
use Laravel\Boost\Install\Detection\DetectionStrategyFactory;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\Skill;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\SkillWriter;

$root = dirname(__DIR__, 5);
chdir($root);

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$skillDir = dirname(__DIR__);
$skillsRoot = dirname($skillDir, 2);
$baseDir = $skillDir.'/upstream';
$manifestPath = $skillDir.'/manifest.json';
$exportRelative = 'storage/framework/boost-skills-sync';
$exportDir = $root.'/'.$exportRelative;

$command = $argv[1] ?? 'status';

if (! in_array($command, ['status', 'merge'], true)) {
    fwrite(STDERR, "Usage: php {$argv[0]} status|merge\n");
    exit(2);
}

/** @var array{skills: array<string, string>, ignored: list<string>} $manifest */
$manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);

/** @var array<string, mixed> $boostConfig */
$boostConfig = json_decode((string) file_get_contents($root.'/boost.json'), true, flags: JSON_THROW_ON_ERROR);

register_shutdown_function(fn () => removeTree($exportDir));

$upstream = exportUpstream($boostConfig, $exportRelative, $exportDir);

// ── Report ─────────────────────────────────────────────────────────

$conflicts = 0;

foreach ($upstream as $name => $skill) {
    if (! isset($manifest['skills'][$name]) && ! in_array($name, $manifest['ignored'], true)) {
        echo "NEW      {$name} ({$skill->package}): add it to manifest.json \"skills\" with a group, or to \"ignored\"\n";
    }
}

foreach ($manifest['skills'] as $name => $group) {
    $local = "{$skillsRoot}/{$group}/{$name}";
    $base = "{$baseDir}/{$name}";
    $fresh = "{$exportDir}/{$name}";

    if (! $upstream->has($name)) {
        echo "GONE     {$name}: no installed package ships it any more; delete it or keep it as a project skill\n";

        continue;
    }

    $upstreamChanges = changedFiles($base, $fresh);
    $localEdits = changedFiles($base, $local);

    if (! is_dir($local)) {
        echo "ADD      {$group}/{$name}: not in the project yet\n";
    } elseif ($upstreamChanges === []) {
        echo 'OK       '.$group.'/'.$name.($localEdits === [] ? '' : '  (local edits: '.implode(', ', $localEdits).')')."\n";

        continue;
    } else {
        echo "UPDATE   {$group}/{$name}: upstream changed ".implode(', ', $upstreamChanges)."\n";
    }

    if ($command === 'merge') {
        $conflicts += mergeSkill($base, $local, $fresh);
        replaceTree($fresh, $base);
    }
}

if ($command === 'status') {
    echo "\nRun `merge` to apply upstream changes.\n";
} elseif ($conflicts > 0) {
    echo "\n{$conflicts} file(s) have conflict markers (<<<<<<<): resolve them, then review `git diff .agents`.\n";
    exit(1);
} else {
    echo "\nMerged. Review `git diff .agents`.\n";
}

// ── Helpers ────────────────────────────────────────────────────────

/**
 * Render every skill the installed packages ship into $exportDir, the way `boost:update` would.
 *
 * @param  array<string, mixed>  $boostConfig
 * @return Collection<string, Skill>
 */
function exportUpstream(array $boostConfig, string $exportRelative, string $exportDir): Collection
{
    removeTree($exportDir);

    $guidelineConfig = new GuidelineConfig;
    $guidelineConfig->usesCloud = (bool) ($boostConfig['cloud'] ?? false);
    $guidelineConfig->aiGuidelines = (array) ($boostConfig['packages'] ?? []);
    $guidelineConfig->hasSkills = true;

    $skills = app(SkillComposer::class)
        ->config($guidelineConfig)
        ->skills()
        ->reject(fn (Skill $skill): bool => $skill->custom);

    $agent = new class(app(DetectionStrategyFactory::class), $exportRelative) extends OpenCode
    {
        public function __construct(DetectionStrategyFactory $strategyFactory, private readonly string $path)
        {
            parent::__construct($strategyFactory);
        }

        public function skillsPath(): string
        {
            return $this->path;
        }
    };

    (new SkillWriter($agent))->writeAll($skills);

    return $skills;
}

/**
 * Three-way merge of one skill: base = last sync, ours = project copy, theirs = fresh export.
 * Returns the number of files left with conflict markers.
 */
function mergeSkill(string $base, string $local, string $fresh): int
{
    $conflicts = 0;
    $files = array_unique([...listFiles($base), ...listFiles($fresh)]);

    foreach ($files as $file) {
        $baseFile = "{$base}/{$file}";
        $localFile = "{$local}/{$file}";
        $freshFile = "{$fresh}/{$file}";

        $baseText = readOrNull($baseFile);
        $localText = readOrNull($localFile);
        $freshText = readOrNull($freshFile);

        if ($freshText === $baseText || $freshText === $localText) {
            continue;
        }

        if ($localText === $baseText) {
            $freshText === null ? unlink($localFile) : writeFile($localFile, $freshText);
            echo "         {$file}: taken from upstream\n";

            continue;
        }

        if ($localText === null || $freshText === null) {
            echo "         {$file}: CONFLICT, deleted on one side and changed on the other; decide by hand\n";
            $conflicts++;

            continue;
        }

        $emptyBase = tempnam(sys_get_temp_dir(), 'boost-base-');
        $baseArgument = $baseText === null ? $emptyBase : $baseFile;

        exec(sprintf(
            'git merge-file -L project -L last-sync -L upstream %s %s %s',
            escapeshellarg($localFile),
            escapeshellarg($baseArgument),
            escapeshellarg($freshFile),
        ), result_code: $status);

        unlink($emptyBase);

        if ($status === 0) {
            echo "         {$file}: merged\n";
        } else {
            echo "         {$file}: CONFLICT, resolve the markers\n";
            $conflicts++;
        }
    }

    return $conflicts;
}

/**
 * Relative paths of the files that differ between two trees (added, removed or changed).
 *
 * @return list<string>
 */
function changedFiles(string $from, string $to): array
{
    $files = array_unique([...listFiles($from), ...listFiles($to)]);
    $changed = array_filter($files, fn (string $file): bool => readOrNull("{$from}/{$file}") !== readOrNull("{$to}/{$file}"));
    sort($changed);

    return array_values($changed);
}

/**
 * @return list<string>
 */
function listFiles(string $dir): array
{
    if (! is_dir($dir)) {
        return [];
    }

    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        $files[] = substr($file->getPathname(), strlen($dir) + 1);
    }

    sort($files);

    return $files;
}

function readOrNull(string $path): ?string
{
    return is_file($path) ? (string) file_get_contents($path) : null;
}

function writeFile(string $path, string $contents): void
{
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }

    file_put_contents($path, $contents);
}

function replaceTree(string $from, string $to): void
{
    removeTree($to);

    foreach (listFiles($from) as $file) {
        writeFile("{$to}/{$file}", (string) file_get_contents("{$from}/{$file}"));
    }
}

function removeTree(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir($dir);
}
