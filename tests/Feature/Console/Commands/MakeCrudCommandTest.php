<?php

/**
 * The project files a run would edit, with their current contents.
 *
 * @return array<string, string>
 */
function makeCrudWiredFiles(): array
{
    $files = [];

    foreach (['lang/en/messages.php', 'lang/id/messages.php', 'database/seeders/ModuleSeeder.php', 'database/seeders/RolePermissionSeeder.php', 'resources/assets/css/app.css', 'modules_statuses.json'] as $path) {
        $files[$path] = (string) file_get_contents(base_path($path));
    }

    return $files;
}

it('lists the files it would write and edit on a dry run, and writes nothing', function () {
    $before = makeCrudWiredFiles();

    $this->artisan('make:crud Widget --fields="title:string:unique,launched_on:date:nullable,active:boolean" --soft-deletes --dry-run')
        ->expectsOutputToContain('Dry run: make:crud Widget would write these files. Nothing was written.')
        ->expectsOutputToContain('create app/Models/Widget.php')
        ->expectsOutputToContain('create database/factories/WidgetFactory.php')
        ->expectsOutputToContain('create modules/Widget/app/Http/Controllers/WidgetController.php')
        ->expectsOutputToContain('create modules/Widget/app/Services/WidgetService.php')
        ->expectsOutputToContain('create modules/Widget/app/Actions/RestoreWidget.php')
        ->expectsOutputToContain('create modules/Widget/app/Actions/FindLiveWidget.php')
        ->expectsOutputToContain('create modules/Widget/app/Services/WidgetHistoryRestorer.php')
        ->expectsOutputToContain('create modules/Widget/app/Actions/SearchWidgets.php')
        ->expectsOutputToContain('create modules/Widget/app/Services/WidgetCommandSearch.php')
        ->expectsOutputToContain('create modules/Widget/app/Providers/WidgetServiceProvider.php')
        ->expectsOutputToContain('create modules/Widget/views/partials/WidgetForm.svelte')
        ->expectsOutputToContain('create modules/Widget/views/partials/history.ts')
        ->expectsOutputToContain('create resources/assets/css/modules/widget.css')
        ->expectsOutputToContain('create tests/Feature/Modules/Widget/WidgetControllerTest.php')
        ->expectsOutputToContain('edit lang/en/messages.php')
        ->expectsOutputToContain('edit database/seeders/ModuleSeeder.php')
        ->expectsOutputToContain('edit resources/assets/css/app.css')
        ->assertSuccessful();

    expect(base_path('modules/Widget'))->not->toBeDirectory()
        ->and(app_path('Models/Widget.php'))->not->toBeFile()
        ->and(glob(database_path('migrations/*_create_widgets_table.php')))->toBe([])
        ->and(makeCrudWiredFiles())->toBe($before);
});

it('leaves the soft-delete actions out without --soft-deletes', function () {
    $this->artisan('make:crud Widget --dry-run')
        ->expectsOutputToContain('create modules/Widget/app/Actions/DeleteWidget.php')
        ->doesntExpectOutputToContain('RestoreWidget')
        ->assertSuccessful();
});

it('leaves the command palette provider out when no field is searchable, but keeps the history provider and restorer', function () {
    $this->artisan('make:crud Widget --fields="amount:integer,active:boolean" --dry-run')
        ->expectsOutputToContain('create modules/Widget/app/Services/WidgetService.php')
        ->doesntExpectOutputToContain('SearchWidgets')
        ->doesntExpectOutputToContain('WidgetCommandSearch')
        ->expectsOutputToContain('create modules/Widget/app/Providers/WidgetServiceProvider.php')
        ->expectsOutputToContain('create modules/Widget/app/Services/WidgetHistoryRestorer.php')
        ->assertSuccessful();
});

it('rejects an invalid field spec with a message', function (string $fields, string $message) {
    $before = makeCrudWiredFiles();

    $this->artisan('make:crud', ['name' => 'Widget', '--fields' => $fields])
        ->expectsOutputToContain($message)
        ->assertFailed();

    expect(base_path('modules/Widget'))->not->toBeDirectory()
        ->and(makeCrudWiredFiles())->toBe($before);
})->with([
    'unknown type' => ['title:money', 'Field [title] has an unknown type [money]'],
    'missing type' => ['title', 'Field [title] has no type'],
    'not snake_case' => ['Title:string', 'Field name [Title] must be snake_case'],
    'reserved name' => ['id:integer', 'Field name [id] is reserved'],
    'unknown modifier' => ['title:string:index', 'Field [title] has an unknown modifier [index]'],
    'unique text' => ['body:text:unique', 'Field [body]: unique is not supported on a text field.'],
    'nullable boolean' => ['active:boolean:nullable', 'Field [active]: a boolean field cannot be nullable.'],
    'listed twice' => ['title:string,title:text', 'Field [title] is listed twice.'],
]);

it('rejects a name that is not PascalCase singular, or an unknown menu group', function (array $input, string $message) {
    $this->artisan('make:crud', [...$input, '--dry-run' => true])
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'lower case' => [['name' => 'widget'], 'The name [widget] must be PascalCase'],
    'plural' => [['name' => 'Widgets'], 'The name [Widgets] must be singular, like Widget.'],
    'unknown group' => [['name' => 'Widget', '--group' => 'nowhere'], 'Unknown menu group [nowhere]'],
]);

it('refuses an existing module without --force', function () {
    $before = makeCrudWiredFiles();

    $this->artisan('make:crud Role')
        ->expectsOutputToContain('Role already exists: modules/Role, app/Models/Role.php. Pass --force to overwrite it.')
        ->assertFailed();

    expect(makeCrudWiredFiles())->toBe($before);
});
