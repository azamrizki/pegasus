<?php

namespace App\Console\Commands;

use App\Support\Crud\CrudField;
use App\Support\Crud\CrudStub;
use Illuminate\Console\Command;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Process\Factory;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Scaffolds a complete CRUD feature module the way the `module-development` skill builds one: `module:make`
 * for the module shell, then the model, migration and factory, the Controller → Service → Action layers,
 * the FormRequests, the Svelte pages, the menu entry, permissions slug, strings, module CSS, the command
 * palette provider (when a field is searchable), the record history with its restorer and a feature test, all
 * from the templates in `stubs/crud`.
 */
class MakeCrudCommand extends Command
{
    /** Fields used when `--fields` is not given. */
    public const DEFAULT_FIELDS = 'name:string:unique,active:boolean';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:crud
        {name : Model name, PascalCase singular (Brand, ProductCategory)}
        {--fields= : Comma-separated name:type[:modifier...]; types string, text, integer, decimal, boolean, date, datetime, email; modifiers nullable, unique}
        {--soft-deletes : Archive rows instead of deleting them, with restore}
        {--group=home : ModuleGroup alias of the menu entry}
        {--icon=tabler:box : Menu icon}
        {--dry-run : List the files it would write and edit, and write nothing}
        {--force : Overwrite an existing module, model and migration}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scaffold a CRUD module: model, migration, factory, controller, service, actions, requests, pages, wiring and tests';

    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly Factory $factory,
        private readonly Application $application,
    ) {
        parent::__construct();
    }

    /**
     * Generate the module, or list what it would write on a dry run.
     */
    public function handle(): int
    {
        $softDeletes = (bool) $this->option('soft-deletes');
        $force = (bool) $this->option('force');

        try {
            $names = $this->names($this->text($this->argument('name')));
            $fields = CrudField::parseList($this->text($this->option('fields')) ?: self::DEFAULT_FIELDS);
            $group = $this->menuGroup($this->text($this->option('group')));
            $icon = $this->menuIcon($this->text($this->option('icon')));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $existing = $this->existing($names);

        if ($existing !== [] && ! $force) {
            $this->error("{$names['name']} already exists: ".implode(', ', $existing).'. Pass --force to overwrite it.');

            return self::FAILURE;
        }

        $files = $this->files($names, $fields, $softDeletes, $icon);
        $edits = $this->edits($names, $fields, $softDeletes, $group, $icon);

        if ($this->option('dry-run')) {
            $this->report($names, $files, $edits);

            return self::SUCCESS;
        }

        $made = $this->call('module:make', ['name' => [$names['name']], '--force' => $force]);

        if ($made !== self::SUCCESS) {
            $this->error("module:make {$names['name']} failed; nothing else was written.");

            return self::FAILURE;
        }

        $this->write($names, $files, $edits);
        $dumped = $this->dumpAutoload();
        $this->nextSteps($names, $dumped);

        return self::SUCCESS;
    }

    /**
     * Every spelling of the module name.
     *
     * @return array{name: string, plural: string, variable: string, slug: string, table: string, title: string, lower: string, lowerPlural: string, article: string, menuLabel: string}
     *
     * @throws InvalidArgumentException
     */
    private function names(string $name): array
    {
        if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', $name) !== 1) {
            throw new InvalidArgumentException("The name [{$name}] must be PascalCase, like Brand or ProductCategory.");
        }

        if (Str::singular($name) !== $name) {
            throw new InvalidArgumentException("The name [{$name}] must be singular, like ".Str::singular($name).'.');
        }

        $plural = Str::pluralStudly($name);
        $lower = Str::lower(Str::headline($name));
        $lowerPlural = Str::lower(Str::headline($plural));

        return [
            'name' => $name,
            'plural' => $plural,
            'variable' => Str::camel($name),
            'slug' => Str::kebab($name),
            'table' => Str::snake($plural),
            'title' => Str::ucfirst($lowerPlural),
            'lower' => $lower,
            'lowerPlural' => $lowerPlural,
            'article' => in_array($lower[0], ['a', 'e', 'i', 'o', 'u'], true) ? 'an' : 'a',
            'menuLabel' => Str::headline($plural),
        ];
    }

    /**
     * The menu group, checked against the groups ModuleSeeder creates.
     *
     * @throws InvalidArgumentException
     */
    private function menuGroup(string $group): string
    {
        $seeder = $this->filesystem
            ->get($this->path('database/seeders/ModuleSeeder.php'));
        preg_match('/\$groups = \[(.*?)\n        \];/s', $seeder, $block);
        preg_match_all("/'([\\w-]+)' => \\['label'/", $block[1] ?? '', $matches);

        if (! in_array($group, $matches[1], true)) {
            throw new InvalidArgumentException("Unknown menu group [{$group}]; ModuleSeeder has: ".implode(', ', $matches[1]).'.');
        }

        return $group;
    }

    /**
     * The menu icon: a lucide name or `tabler:<name>`.
     *
     * @throws InvalidArgumentException
     */
    private function menuIcon(string $icon): string
    {
        if (preg_match('/^(tabler:)?[a-z0-9]+(-[a-z0-9]+)*$/', $icon) !== 1) {
            throw new InvalidArgumentException("The icon [{$icon}] must be a kebab-case name, optionally prefixed with tabler:.");
        }

        return $icon;
    }

    /**
     * The generated paths that already exist, relative to the project.
     *
     * @param  array{name: string, table: string}  $names
     * @return list<string>
     */
    private function existing(array $names): array
    {
        $paths = ["modules/{$names['name']}", "app/Models/{$names['name']}.php"];
        $migration = $this->existingMigration($names['table']);

        if ($migration !== null) {
            $paths[] = $migration;
        }

        return array_values(array_filter($paths, fn (string $path): bool => $this->filesystem
            ->exists($this->path($path))));
    }

    /**
     * The migration already creating this table, relative to the project.
     */
    private function existingMigration(string $table): ?string
    {
        $found = $this->filesystem
            ->glob($this->path("database/migrations/*_create_{$table}_table.php"));

        return $found === [] ? null : 'database/migrations/'.basename($found[0]);
    }

    /**
     * Every file to write, relative path => contents.
     *
     * @param  array{name: string, plural: string, variable: string, slug: string, table: string, title: string, lower: string, lowerPlural: string, article: string, menuLabel: string}  $names
     * @param  list<CrudField>  $fields
     * @return array<string, string>
     */
    private function files(array $names, array $fields, bool $softDeletes, string $icon): array
    {
        $flags = $this->flags($fields, $softDeletes);
        $values = $this->values($names, $fields, $softDeletes, $icon);
        $name = $names['name'];
        $module = "modules/{$name}";
        $migration = $this->existingMigration($names['table'])
            ?? 'database/migrations/'.now()->format('Y_m_d_His')."_create_{$names['table']}_table.php";

        $stubs = [
            "app/Models/{$name}.php" => 'model',
            $migration => 'migration',
            "database/factories/{$name}Factory.php" => 'factory',
            "{$module}/routes/web.php" => 'routes',
            "{$module}/app/Http/Controllers/{$name}Controller.php" => 'controller',
            "{$module}/app/Http/Requests/{$name}TableRequest.php" => 'requests/table-request',
            "{$module}/app/Http/Requests/Save{$name}Request.php" => 'requests/save-request',
            "{$module}/app/Services/{$name}Service.php" => 'service',
            "{$module}/app/Actions/{$name}TableQuery.php" => 'actions/table-query',
            "{$module}/app/Actions/Paginate{$names['plural']}.php" => 'actions/paginate',
            "{$module}/app/Actions/Create{$name}.php" => 'actions/create',
            "{$module}/app/Actions/Update{$name}.php" => 'actions/update',
            "{$module}/app/Actions/Delete{$name}.php" => $softDeletes ? 'actions/delete-archive' : 'actions/delete',
            "{$module}/app/Actions/FindLive{$name}.php" => 'actions/find-live',
            "{$module}/app/Services/{$name}HistoryRestorer.php" => 'restorer',
        ];

        if ($softDeletes) {
            $stubs["{$module}/app/Actions/Find{$name}.php"] = 'actions/find';
            $stubs["{$module}/app/Actions/Restore{$name}.php"] = 'actions/restore';
        }

        if ($flags['hasSearch']) {
            $stubs["{$module}/app/Actions/Search{$names['plural']}.php"] = 'actions/search';
            $stubs["{$module}/app/Services/{$name}CommandSearch.php"] = 'command-search';
        }

        $stubs += [
            "{$module}/app/Providers/{$name}ServiceProvider.php" => 'provider',
            "{$module}/views/Index.svelte" => 'views/Index.svelte',
            "{$module}/views/Create.svelte" => 'views/Create.svelte',
            "{$module}/views/Edit.svelte" => 'views/Edit.svelte',
            "{$module}/views/partials/{$name}Form.svelte" => 'views/Form.svelte',
            "{$module}/views/partials/history.ts" => 'views/history.ts',
            "resources/assets/css/modules/{$names['slug']}.css" => 'css',
            "tests/Feature/Modules/{$name}/{$name}ControllerTest.php" => 'test',
        ];

        $files = [];

        foreach ($stubs as $path => $stub) {
            $template = $this->filesystem
                ->get($this->path("stubs/crud/{$stub}.stub"));
            $contents = CrudStub::render($template, $flags, $values);
            $files[$path] = str_ends_with($path, '.php') ? CrudStub::sortImports($contents) : $contents;
        }

        return $files;
    }

    /**
     * The block flags of the stubs.
     *
     * @param  list<CrudField>  $fields
     * @return array<string, bool>
     */
    private function flags(array $fields, bool $softDeletes): array
    {
        $any = fn (callable $test): bool => array_filter($fields, $test) !== [];

        return [
            'softDeletes' => $softDeletes,
            'hasBooleans' => $any(fn (CrudField $field): bool => $field->isBoolean()),
            'hasFlags' => $any(fn (CrudField $field): bool => $field->isBoolean() && ! $field->isStatus()),
            'hasUnique' => $any(fn (CrudField $field): bool => $field->unique),
            'hasSearch' => $any(fn (CrudField $field): bool => $field->isSearchable()),
            'hasSearchGroup' => count(array_filter($fields, fn (CrudField $field): bool => $field->isSearchable())) > 1,
            'hasRequired' => $any(fn (CrudField $field): bool => $field->isRequired()),
            'hasDateTimes' => $any(fn (CrudField $field): bool => $field->isDateTime()),
        ];
    }

    /**
     * The placeholder values of the stubs, built per field.
     *
     * @param  array{name: string, plural: string, variable: string, slug: string, table: string, title: string, lower: string, lowerPlural: string, article: string, menuLabel: string}  $names
     * @param  list<CrudField>  $fields
     * @return array<string, string>
     */
    private function values(array $names, array $fields, bool $softDeletes, string $icon): array
    {
        $name = $names['name'];
        $variable = $names['variable'];
        $map = fn (callable $callback, ?array $only = null): array => array_values(array_map($callback, $only ?? $fields));
        $lines = fn (array $items): string => implode("\n", $items);
        $list = fn (array $items): string => implode(', ', $items);
        $quote = fn (string $value): string => "'{$value}'";

        $booleans = array_values(array_filter($fields, fn (CrudField $field): bool => $field->isBoolean()));
        $searchable = array_values(array_filter($fields, fn (CrudField $field): bool => $field->isSearchable()));
        $unique = array_values(array_filter($fields, fn (CrudField $field): bool => $field->unique));
        $stored = array_values(array_filter($fields, fn (CrudField $field): bool => $field->storedSample() !== null));
        $sortField = array_values(array_filter($searchable, fn (CrudField $field): bool => ! $field->nullable))[0] ?? null;
        $labelField = $sortField ?? $searchable[0] ?? null;
        $labelOf = fn (string $row): string => match (true) {
            $labelField === null => "`#\${{$row}.id}`",
            $labelField->nullable => "{$row}.{$labelField->name} ?? ''",
            default => "{$row}.{$labelField->name}",
        };

        $filterKeys = $map(fn (CrudField $field): string => "{$field->name}: bool|null", $booleans);
        $filtersType = fn (bool $optional): string => 'array{'.$list([
            'search'.($optional ? '?' : '').': string|null',
            ...($softDeletes ? ['archive'.($optional ? '?' : '').': bool'] : []),
            ...array_map(fn (string $key): string => $optional ? preg_replace('/^(\w+):/', '$1?:', $key) ?? $key : $key, $filterKeys),
            'sortColumn'.($optional ? '?' : '').': string|null',
            'sortDir'.($optional ? '?' : '').': string|null',
        ]).'}';

        $columns = [];
        $copied = false;

        foreach ($fields as $field) {
            $column = $field->tableColumn($variable, ! $copied && $field->isSearchable());
            $copied = $copied || $field->isSearchable();

            if ($column !== null) {
                $columns[] = $column;
            }
        }

        $elements = array_unique(['AppForm', ...$map(fn (CrudField $field): string => $field->element())]);
        sort($elements);

        return [
            ...$names,
            'properties' => $lines($map(fn (CrudField $field): string => "* @property {$field->propertyType()} \${$field->name}")),
            'fillable' => $this->fillable($map(fn (CrudField $field): string => $quote($field->name))),
            'casts' => $this->casts($fields),
            'migrationColumns' => $lines($map(fn (CrudField $field): string => $field->column())),
            'factory' => $lines($map(fn (CrudField $field): string => $field->factory())),
            'filtersType' => $filtersType(true),
            'filtersShape' => $filtersType(false),
            'dataType' => 'array{'.$list($map(fn (CrudField $field): string => "{$field->name}: {$field->dataType()}")).'}',
            'editFormType' => "array{{$variable}: array{".$list(['id: int', ...$map(fn (CrudField $field): string => "{$field->name}: {$field->editType()}")]).'}}',
            'exportColumns' => $lines($map(fn (CrudField $field): string => $field->exportColumn($name, $variable, $variable))),
            'editValues' => $lines($map(fn (CrudField $field): string => $field->editValue($variable))),
            'liveValues' => $lines($map(fn (CrudField $field): string => $field->liveValue($variable))),
            'storageValues' => $lines(array_values(array_filter($map(fn (CrudField $field): ?string => $field->storageValue())))),
            'sortable' => $list(array_map($quote, ['id', ...array_map(fn (CrudField $field): string => $field->name, array_filter($fields, fn (CrudField $field): bool => $field->type !== 'text')), 'created_at', 'updated_at'])),
            'sortColumn' => $sortField->name ?? 'created_at',
            'sortDir' => $sortField === null ? 'desc' : 'asc',
            'queryDescription' => $this->queryDescription($names, $searchable, $booleans, $softDeletes),
            'queryClauses' => $this->queryClauses($searchable, $booleans),
            'tableRequestScope' => $list(['search', ...($softDeletes ? ['archive switch'] : []), ...$map(fn (CrudField $field): string => "{$field->labelLower()} filter", $booleans)]),
            'filterRules' => $lines($map(fn (CrudField $field): string => "'{$field->name}' => ['nullable', 'in:true,false,1,0'],", $booleans)),
            'filterGetters' => $lines($map(fn (CrudField $field): string => "'{$field->name}' => \$this->filled('{$field->name}') ? \$this->boolean('{$field->name}') : null,", $booleans)),
            'rules' => $lines($map(fn (CrudField $field): string => $field->rules($name))),
            'restoreFields' => $list($map(fn (CrudField $field): string => $quote($field->name))),
            'restoreData' => $lines($map(fn (CrudField $field): string => $field->restoreValue())),
            'attributes' => $lines($map(fn (CrudField $field): string => "'{$field->name}' => \$this->translate('messages.{$variable}.fields.{$field->name}'),")),
            'dataNote' => $booleans === [] ? '' : ' An unchecked switch means off.',
            'getters' => $lines($map(fn (CrudField $field): string => $field->getter())),
            'moduleLower' => Str::lower($name),
            'providerSummary' => $searchable === [] ? '' : ', its group of the command palette',
            'pageImports' => $booleans === [] ? 'HistorySheet, PageTitle' : 'HistorySheet, PageTitle, StatusBadge',
            'historyFields' => $lines($map(fn (CrudField $field): string => "{$field->name}: t('{$variable}.fields.{$field->name}'),")),
            'rowType' => $lines($map(fn (CrudField $field): string => $field->rowType())),
            'filterDefaults' => $list($map(fn (CrudField $field): string => "{$field->name}: ''", $booleans)),
            'filterLabels' => $lines($map(fn (CrudField $field): string => $field->filterLabel($variable), $booleans)),
            'columns' => $lines($columns),
            'rowLabel' => $labelOf('row'),
            'historyLabel' => $labelOf('historyRow'),
            'cellSnippets' => $this->cellSnippets($variable, $booleans, $softDeletes),
            'tableProps' => $softDeletes ? 'exportable archivable numbered' : 'exportable numbered',
            'filterElements' => $lines($map(fn (CrudField $field): string => $field->filterElement($variable), $booleans)),
            'valuesType' => $lines($map(fn (CrudField $field): string => $field->valueType())),
            'editLabel' => $labelOf($variable),
            'formImports' => $list($elements),
            'emptyValues' => $list($map(fn (CrudField $field): string => $field->emptyValue())),
            'formDefaults' => $lines($map(fn (CrudField $field): string => $field->formDefault($variable))),
            'elements' => $lines($map(fn (CrudField $field): string => $field->elementTag($variable))),
            'payload' => $lines($map(fn (CrudField $field): string => "'{$field->name}' => {$field->sample()},")),
            'searchField' => $searchable[0]->name ?? '',
            'flagField' => $booleans[0]->name ?? '',
            'flagLabel' => ($booleans[0] ?? null)?->labelLower() ?? '',
            'csvHeader' => $list(array_map($quote, [...$map(fn (CrudField $field): string => $field->exportLabel()), 'Created'])),
            'checkKeys' => $list($map(fn (CrudField $field): string => $quote($field->name), $stored)),
            'checkValues' => $list($map(fn (CrudField $field): string => "'{$field->name}' => {$field->storedSample()}", $stored)),
            'requiredFields' => $list($map(fn (CrudField $field): string => $quote($field->name), array_values(array_filter($fields, fn (CrudField $field): bool => $field->isRequired())))),
            'invalidPayload' => $lines($map(fn (CrudField $field): string => "'{$field->name}' => {$field->invalidSample()},")),
            'invalidFields' => $list($map(fn (CrudField $field): string => $quote($field->name))),
            'uniqueField' => $unique[0]->name ?? '',
            'uniqueValue' => $unique === [] ? "''" : $unique[0]->sample(),
            'uniqueLabel' => ($unique[0] ?? null)?->labelLower() ?? '',
            ...$this->commandValues($names, $searchable, $icon),
        ];
    }

    /**
     * The placeholders of the command palette provider, its search action and its test: the title is the first
     * searchable field (`#<id>` when it is empty), the subtitle the second one, if any.
     *
     * @param  array{name: string, plural: string, variable: string}  $names
     * @param  list<CrudField>  $searchable
     * @return array<string, string>
     */
    private function commandValues(array $names, array $searchable, string $icon): array
    {
        $variable = $names['variable'];
        $title = $searchable[0] ?? null;
        $subtitle = $searchable[1] ?? null;

        if ($title === null) {
            return [];
        }

        $likes = array_map(fn (CrudField $field): string => "->orWhereLike('{$field->name}', \"%{\$term}%\")", array_slice($searchable, 1));
        $labels = array_map(fn (CrudField $field): string => $field->labelLower(), $searchable);
        $lastLabel = array_pop($labels);

        return [
            'variablePlural' => Str::camel($names['plural']),
            'icon' => $icon,
            'commandTitleField' => $title->name,
            'commandColumns' => implode(', ', array_map(fn (string $column): string => "'{$column}'", array_filter(['id', $title->name, $subtitle?->name]))),
            'commandWhere' => $likes === []
                ? "->whereLike('{$title->name}', \"%{\$term}%\")"
                : "->where(fn (Builder \$query) => \$query\n    ->whereLike('{$title->name}', \"%{\$term}%\")\n    ".implode("\n    ", $likes).')',
            'commandFieldsText' => $labels === [] ? (string) $lastLabel : implode(', ', $labels)." or {$lastLabel}",
            'commandTitle' => $title->nullable ? "\${$variable}->{$title->name} ?? '#'.\${$variable}->id" : "\${$variable}->{$title->name}",
            'commandSubtitle' => $subtitle === null ? 'null' : "\${$variable}->{$subtitle->name}",
            'commandSample' => $title->type === 'email' ? "'zebra.palette@example.com'" : "'Zebra palette'",
        ];
    }

    /**
     * The `#[Fillable]` attribute: one line, or one name per line when it would be too long.
     *
     * @param  list<string>  $names
     */
    private function fillable(array $names): string
    {
        $line = '#[Fillable(['.implode(', ', $names).'])]';

        if (strlen($line) <= 120) {
            return $line;
        }

        return "#[Fillable([\n    ".implode(",\n    ", $names).",\n])]";
    }

    /**
     * The body of the model's `casts()`.
     *
     * @param  list<CrudField>  $fields
     */
    private function casts(array $fields): string
    {
        $casts = [];

        foreach ($fields as $field) {
            $cast = $field->cast();

            if ($cast !== null) {
                $casts[] = "    '{$field->name}' => '{$cast}',";
            }
        }

        return $casts === [] ? 'return [];' : "return [\n".implode("\n", $casts)."\n];";
    }

    /**
     * The docblock summary of the table query action, as docblock lines.
     *
     * @param  array{lowerPlural: string}  $names
     * @param  list<CrudField>  $searchable
     * @param  list<CrudField>  $booleans
     */
    private function queryDescription(array $names, array $searchable, array $booleans, bool $softDeletes): string
    {
        $parts = $searchable === [] ? [] : ['the search term'];

        foreach ($booleans as $field) {
            $parts[] = "the {$field->labelLower()} filter";
        }

        $last = array_pop($parts);
        $matching = $last === null ? '' : ' matching '.($parts === [] ? $last : implode(', ', $parts)." and {$last}");
        $rows = $softDeletes ? "Live or archived {$names['lowerPlural']} (the archive switch)" : Str::ucfirst($names['lowerPlural']);
        $sentence = "{$rows}{$matching}, sorted by a whitelisted column.".($last === null ? '' : ' A missing or null filter is skipped.');

        return '* '.str_replace("\n", "\n* ", wordwrap($sentence, 110));
    }

    /**
     * The search and filter statements of the table query action, each after a blank line.
     *
     * @param  list<CrudField>  $searchable
     * @param  list<CrudField>  $booleans
     */
    private function queryClauses(array $searchable, array $booleans): string
    {
        $clauses = [];

        if ($searchable !== []) {
            $first = array_shift($searchable);
            $search = $searchable === []
                ? "    \$query->whereLike('{$first->name}', \"%{\$search}%\");"
                : "    \$query->where(fn (Builder \$query) => \$query\n        ->whereLike('{$first->name}', \"%{\$search}%\")"
                    .implode('', array_map(fn (CrudField $field): string => "\n        ->orWhereLike('{$field->name}', \"%{\$search}%\")", $searchable)).');';
            $clauses[] = "\n\$search = \$filters['search'] ?? null;\n\nif (\$search !== null && \$search !== '') {\n{$search}\n}";
        }

        foreach ($booleans as $field) {
            $clauses[] = "\nif (isset(\$filters['{$field->name}'])) {\n    \$query->where('{$field->name}', \$filters['{$field->name}']);\n}";
        }

        return implode("\n", $clauses);
    }

    /**
     * The cell snippets of the Index page: the status badge of `active` (archived wins with soft deletes)
     * and the yes/no badge of the other switches. The status snippet types its row inline: it uses nothing
     * of the component, so Svelte hoists it out of the instance script, where `Row` is not visible.
     *
     * @param  list<CrudField>  $booleans
     */
    private function cellSnippets(string $section, array $booleans, bool $softDeletes): string
    {
        $snippets = [];
        [$rowType, $status] = $softDeletes
            ? ['{ active: boolean; deleted_at: string | null }', "row.deleted_at ? 'archived' : row.active ? 'active' : 'inactive'"]
            : ['{ active: boolean }', "row.active ? 'active' : 'inactive'"];

        foreach ($booleans as $field) {
            if ($field->isStatus() && ! in_array('status', array_keys($snippets), true)) {
                $snippets['status'] = "{#snippet status({ row }: { row: {$rowType} })}\n    <StatusBadge status={{$status}} />\n{/snippet}";
            }

            if (! $field->isStatus() && ! in_array('flag', array_keys($snippets), true)) {
                $snippets['flag'] = "{#snippet flag({ value }: { value: unknown })}\n    {#if value === true}\n        <StatusBadge tone=\"success\" label={t('{$section}.filter.yes')} />\n    {:else}\n        <StatusBadge tone=\"neutral\" label={t('{$section}.filter.no')} />\n    {/if}\n{/snippet}";
            }
        }

        return $snippets === [] ? '' : "\n".implode("\n\n", $snippets);
    }

    /**
     * The edits of existing files, relative path => new contents, or null when the file already has the
     * entry (skipped with a warning).
     *
     * @param  array{name: string, plural: string, variable: string, slug: string, table: string, title: string, lower: string, lowerPlural: string, article: string, menuLabel: string}  $names
     * @param  list<CrudField>  $fields
     * @return array<string, string|null>
     */
    private function edits(array $names, array $fields, bool $softDeletes, string $group, string $icon): array
    {
        $edits = [];

        foreach (['en', 'id'] as $locale) {
            $path = "lang/{$locale}/messages.php";
            $edits[$path] = $this->langEdit($this->read($path), $names, $fields, $softDeletes, $locale);
        }

        $edits['database/seeders/ModuleSeeder.php'] = $this->menuEdit($this->read('database/seeders/ModuleSeeder.php'), $names, $group, $icon);
        $edits['database/seeders/RolePermissionSeeder.php'] = $this->slugEdit($this->read('database/seeders/RolePermissionSeeder.php'), $names['slug']);
        $edits['resources/assets/css/app.css'] = $this->cssEdit($this->read('resources/assets/css/app.css'), $names['slug']);

        return $edits;
    }

    /**
     * The messages file with the module section added before the closing bracket.
     *
     * @param  array{variable: string, title: string, lower: string}  $names
     * @param  list<CrudField>  $fields
     */
    private function langEdit(string $contents, array $names, array $fields, bool $softDeletes, string $locale): ?string
    {
        $section = $names['variable'];

        if (preg_match("/^    '{$section}' => \\[/m", $contents) === 1) {
            return null;
        }

        $close = strrpos($contents, "\n];");

        if ($close === false) {
            return null;
        }

        $strings = $this->langStrings($names, $fields, $softDeletes, $locale);
        $block = '    '.$this->phpString($section).' => '.$this->phpArray($strings, 1).',';

        return substr($contents, 0, $close)."\n".$block.substr($contents, $close);
    }

    /**
     * The strings of the module section in one locale.
     *
     * @param  array{title: string, lower: string}  $names
     * @param  list<CrudField>  $fields
     * @return array<string, string|array<string, string>>
     */
    private function langStrings(array $names, array $fields, bool $softDeletes, string $locale): array
    {
        $lower = $names['lower'];
        $sentence = Str::ucfirst($lower);
        $english = $locale === 'en';
        $labels = [];

        foreach ($fields as $field) {
            $labels[$field->name] = $english ? $field->label() : $field->indonesianLabel();
        }

        $strings = [
            'title' => $english ? $names['title'] : $sentence,
            'createTitle' => $english ? "Add {$lower}" : "Tambah {$lower}",
            'editTitle' => $english ? 'Edit {name}' : 'Ubah {name}',
            'editHeading' => $english ? "Edit {$lower}:" : "Ubah {$lower}:",
            'fields' => $labels,
        ];

        $hasFlags = array_filter($fields, fn (CrudField $field): bool => $field->isBoolean() && ! $field->isStatus()) !== [];

        if ($hasFlags) {
            $strings['filter'] = $english ? ['yes' => 'Yes', 'no' => 'No'] : ['yes' => 'Ya', 'no' => 'Tidak'];
        }

        $strings['confirm'] = match (true) {
            $softDeletes && $english => [
                'archiveTitle' => "Archive {$lower} \"{name}\"?",
                'archiveDescription' => "The {$lower} can be restored later.",
                'archive' => 'Archive',
                'deleteTitle' => "Delete {$lower} \"{name}\" permanently?",
                'deleteDescription' => 'This cannot be undone.',
            ],
            $softDeletes => [
                'archiveTitle' => "Arsipkan {$lower} \"{name}\"?",
                'archiveDescription' => "{$sentence} dapat dipulihkan nanti.",
                'archive' => 'Arsipkan',
                'deleteTitle' => "Hapus permanen {$lower} \"{name}\"?",
                'deleteDescription' => 'Tindakan ini tidak dapat dibatalkan.',
            ],
            $english => ['deleteTitle' => "Delete {$lower} \"{name}\"?", 'deleteDescription' => 'This cannot be undone.'],
            default => ['deleteTitle' => "Hapus {$lower} \"{name}\"?", 'deleteDescription' => 'Tindakan ini tidak dapat dibatalkan.'],
        };

        $strings['flash'] = $english
            ? ['created' => "{$sentence} created.", 'updated' => "{$sentence} updated.", 'deleted' => $softDeletes ? "{$sentence} permanently deleted." : "{$sentence} deleted."]
            : ['created' => "{$sentence} dibuat.", 'updated' => "{$sentence} diperbarui.", 'deleted' => $softDeletes ? "{$sentence} dihapus permanen." : "{$sentence} dihapus."];

        if ($softDeletes) {
            $strings['flash'] += $english
                ? ['archived' => "{$sentence} archived.", 'restored' => "{$sentence} restored."]
                : ['archived' => "{$sentence} diarsipkan.", 'restored' => "{$sentence} dipulihkan."];
        }

        return $strings;
    }

    /**
     * ModuleSeeder with the menu entry added after the last entry of its group, at the next free order.
     *
     * @param  array{slug: string, menuLabel: string}  $names
     */
    private function menuEdit(string $contents, array $names, string $group, string $icon): ?string
    {
        $slug = $names['slug'];
        $start = strpos($contents, '$modules = [');
        $end = $start === false ? false : strpos($contents, "\n        ];", $start);

        if ($start === false || $end === false || str_contains($contents, "'alias' => '{$slug}'")) {
            return null;
        }

        $block = substr($contents, $start, $end - $start);
        preg_match_all("/^.*'group' => '".preg_quote($group, '/')."'.*'order' => (\\d+).*$/m", $block, $matches, PREG_OFFSET_CAPTURE);
        $orders = array_map(fn (array $match): int => (int) $match[0], $matches[1]);
        $order = $orders === [] ? 1 : max($orders) + 1;
        $entry = '            ['.implode(', ', [
            "'alias' => ".$this->phpString($slug),
            "'label' => ".$this->phpString($names['menuLabel']),
            "'icon' => ".$this->phpString($icon),
            "'url' => ".$this->phpString("/{$slug}"),
            "'route_name' => ".$this->phpString("{$slug}.index"),
            "'permission' => [".$this->phpString("{$slug}.read").']',
            "'group' => ".$this->phpString($group),
            "'order' => {$order}",
        ]).'],';
        $last = $matches[0] === [] ? null : $matches[0][array_key_last($matches[0])];
        $at = $last === null ? $end : $start + $last[1] + strlen($last[0]);

        return substr($contents, 0, $at)."\n".$entry.substr($contents, $at);
    }

    /**
     * RolePermissionSeeder with the slug added to `$fallbackSlugs`.
     */
    private function slugEdit(string $contents, string $slug): ?string
    {
        $start = strpos($contents, '$fallbackSlugs = [');
        $end = $start === false ? false : strpos($contents, "\n    ];", $start);

        if ($start === false || $end === false || str_contains(substr($contents, $start, $end - $start), "'{$slug}',")) {
            return null;
        }

        return substr($contents, 0, $end)."\n        '{$slug}',".substr($contents, $end);
    }

    /**
     * app.css with the module stylesheet imported after the other module imports.
     */
    private function cssEdit(string $contents, string $slug): ?string
    {
        $import = "@import './modules/{$slug}.css';";

        if (str_contains($contents, $import)) {
            return null;
        }

        preg_match_all("/^@import '\\.\\/modules\\/.*$/m", $contents, $matches, PREG_OFFSET_CAPTURE);
        $last = $matches[0] === [] ? null : $matches[0][array_key_last($matches[0])];

        if ($last === null) {
            return rtrim($contents)."\n".$import."\n";
        }

        $at = $last[1] + strlen($last[0]);

        return substr($contents, 0, $at)."\n".$import.substr($contents, $at);
    }

    /**
     * Print what a run would write and edit.
     *
     * @param  array{name: string}  $names
     * @param  array<string, string>  $files
     * @param  array<string, string|null>  $edits
     */
    private function report(array $names, array $files, array $edits): void
    {
        $this->components->info("Dry run: make:crud {$names['name']} would write these files. Nothing was written.");
        $this->line("  <fg=gray>module:make {$names['name']}</> modules/{$names['name']}/module.json, composer.json, app/Providers/{$names['name']}ServiceProvider.php, modules_statuses.json");

        foreach (array_keys($files) as $path) {
            $exists = $this->filesystem
                ->exists($this->path($path));
            $this->line('  '.($exists ? '<fg=yellow>overwrite</>' : '<fg=green>create</>')." {$path}");
        }

        foreach ($edits as $path => $contents) {
            $this->line('  '.($contents === null ? '<fg=gray>skip</>' : '<fg=blue>edit</>')." {$path}".($contents === null ? ' (already wired)' : ''));
        }

        $this->line('  <fg=blue>run</> composer dump-autoload');
    }

    /**
     * Write the files over the module:make shell, drop the placeholder .gitkeep files of the folders that
     * now hold code, end modules_statuses.json with the newline nwidart leaves out, and apply the edits.
     *
     * @param  array{name: string}  $names
     * @param  array<string, string>  $files
     * @param  array<string, string|null>  $edits
     */
    private function write(array $names, array $files, array $edits): void
    {
        foreach ($files as $path => $contents) {
            $this->filesystem
                ->ensureDirectoryExists(dirname($this->path($path)));
            $this->filesystem
                ->put($this->path($path), $contents);
            $this->line("  <fg=green>write</> {$path}");
        }

        foreach (['app/Actions', 'app/Services', 'app/Http/Controllers', 'app/Http/Requests', 'routes'] as $folder) {
            $this->filesystem
                ->delete($this->path("modules/{$names['name']}/{$folder}/.gitkeep"));
        }

        $statuses = $this->read('modules_statuses.json');

        if (! str_ends_with($statuses, "\n")) {
            $this->filesystem
                ->put($this->path('modules_statuses.json'), $statuses."\n");
        }

        foreach ($edits as $path => $contents) {
            if ($contents === null) {
                $this->components->warn("{$path} already has the {$names['name']} entry; left as is.");

                continue;
            }

            $this->filesystem
                ->put($this->path($path), $contents);
            $this->line("  <fg=blue>edit</> {$path}");
        }
    }

    /**
     * Run `composer dump-autoload` so the module namespace (merged by composer-merge-plugin) loads.
     */
    private function dumpAutoload(): bool
    {
        $result = $this->factory
            ->newPendingProcess()
            ->path($this->path(''))
            ->timeout(300)
            ->run(['composer', 'dump-autoload', '--no-interaction']);

        if (! $result->successful()) {
            $this->components->warn('composer dump-autoload failed; run it yourself.');
        }

        return $result->successful();
    }

    /**
     * Print what the developer still has to run.
     *
     * @param  array{name: string}  $names
     */
    private function nextSteps(array $names, bool $dumped): void
    {
        $steps = [
            ...($dumped ? [] : ['composer dump-autoload']),
            'php artisan migrate',
            'php artisan db:seed --class=ModuleSeeder',
            'php artisan db:seed --class=RolePermissionSeeder',
            'php artisan wayfinder:generate --with-form --path=resources/frontend/wayfinder   (vite dev/build also does it)',
            "php artisan test --compact tests/Feature/Modules/{$names['name']}",
            'pnpm run build',
            'php artisan optimize   (where config and routes are cached)',
        ];

        $this->components->info("{$names['name']} module generated. Next steps:");

        foreach ($steps as $step) {
            $this->line("  {$step}");
        }
    }

    /**
     * A project file's contents.
     */
    private function read(string $path): string
    {
        return $this->filesystem
            ->get($this->path($path));
    }

    /**
     * The absolute path of a project file.
     */
    private function path(string $path): string
    {
        return $this->application
            ->basePath($path);
    }

    /**
     * An argument or option as a string ('' when missing).
     */
    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * A PHP array literal, one entry per line, indented `$depth` levels.
     *
     * @param  array<string, string|array<string, string>>  $values
     */
    private function phpArray(array $values, int $depth): string
    {
        $pad = str_repeat('    ', $depth + 1);
        $lines = ['['];

        foreach ($values as $key => $value) {
            $lines[] = $pad.$this->phpString($key).' => '.(is_array($value) ? $this->phpArray($value, $depth + 1) : $this->phpString($value)).',';
        }

        $lines[] = str_repeat('    ', $depth).']';

        return implode("\n", $lines);
    }

    /**
     * A single-quoted PHP string literal.
     */
    private function phpString(string $value): string
    {
        return "'".str_replace(['\\', "'"], ['\\\\', "\\'"], $value)."'";
    }
}
