<?php

namespace App\Console\Commands;

use App\Support\Changelog;
use App\Support\Version;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Process;

/**
 * Releases the next semantic version: version.json, CHANGELOG.md, commit, tag.
 */
class VersionBumpCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'version:bump
        {type? : major, minor or patch — derived from the commits when omitted}
        {--dry-run : Show the next version and changelog section without writing anything}
        {--no-changelog : Leave CHANGELOG.md untouched}
        {--no-commit : Write the files but do not commit or tag}
        {--no-tag : Commit the release without creating a git tag}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bump the semantic version, update the changelog, and tag the release';

    /**
     * Release the next version: version.json, CHANGELOG.md, commit, tag.
     */
    public function handle(): int
    {
        $current = Version::number();
        $tag = Changelog::lastTag();
        $commits = Changelog::commitsSince($tag);
        $type = $this->argument('type') ?? Changelog::bumpType($commits);

        if (! in_array($type, ['major', 'minor', 'patch'], true)) {
            $this->error("Invalid bump type: {$type}. Use major, minor or patch.");

            return self::FAILURE;
        }

        $next = Version::bump($current, $type);
        $date = Carbon::now()->format('Y-m-d');
        $section = Changelog::render($next, $date, $commits);

        $this->table(['Current', 'Type', 'Next', 'Since', 'Commits'], [[
            $current,
            $type,
            $next,
            $tag ?? '(first release)',
            count($commits),
        ]]);

        $this->line($section);

        if ($this->option('dry-run')) {
            $this->comment('Dry run — nothing was written.');

            return self::SUCCESS;
        }

        if (! $this->option('no-commit') && ! $this->treeIsClean()) {
            $this->error('Working tree is dirty. Commit or stash first, or pass --no-commit.');

            return self::FAILURE;
        }

        Version::write($next);
        $this->info("version.json → {$next}");

        if (! $this->option('no-changelog')) {
            Changelog::prepend($section);
            $this->info('CHANGELOG.md updated.');
        }

        return $this->option('no-commit')
            ? $this->finishWithoutCommit()
            : $this->commitRelease($next);
    }

    /**
     * Commit the release files and, unless opted out, tag the commit.
     */
    protected function commitRelease(string $next): int
    {
        $files = array_filter([
            'version.json',
            $this->option('no-changelog') ? null : 'CHANGELOG.md',
        ]);

        if (! $this->git(array_merge(['git', 'add'], $files))) {
            $this->error('git add failed.');

            return self::FAILURE;
        }

        if (! $this->git(['git', 'commit', '-m', "chore(release): v{$next}"])) {
            $this->error('git commit failed.');

            return self::FAILURE;
        }

        $this->info("Committed chore(release): v{$next}");

        if ($this->option('no-tag')) {
            $this->comment('Tag skipped. Push with: git push');

            return self::SUCCESS;
        }

        if (! $this->git(['git', 'tag', '-a', "v{$next}", '-m', "v{$next}"])) {
            $this->error("git tag v{$next} failed — the tag may already exist.");

            return self::FAILURE;
        }

        $this->info("Tagged v{$next}");
        $this->comment('Push with: git push --follow-tags');

        return self::SUCCESS;
    }

    /**
     * Report the files left staged for the operator to commit themselves.
     */
    protected function finishWithoutCommit(): int
    {
        $this->comment('Commit and tag skipped — files are written but uncommitted.');

        return self::SUCCESS;
    }

    /**
     * Whether the working tree has no uncommitted changes.
     */
    protected function treeIsClean(): bool
    {
        $result = Process::path(base_path())->run(['git', 'status', '--porcelain']);

        return $result->successful() && trim($result->output()) === '';
    }

    /**
     * Run a git command in the project root and report whether it succeeded.
     *
     * @param  list<string>  $command
     */
    protected function git(array $command): bool
    {
        return Process::path(base_path())->run($command)->successful();
    }
}
