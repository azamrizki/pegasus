<?php

namespace App\Http\Controllers;

use App\Services\MenuService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Base of every controller. Controllers stay HTTP-only: they validate, call a
 * service and return a response.
 */
abstract class Controller
{
    /** Alias of the controller's row in the `modules` table; drives the page header. */
    protected ?string $moduleAlias = null;

    /**
     * Render an Inertia page with a `pageHeader` prop resolved from the menu.
     *
     * @param  string  $page  Page name, e.g. `Operator::Index` for modules/Operator/views/Index.svelte.
     * @param  array<string, mixed>  $props
     * @param  string|array{label: string, icon?: string|null}|null  $title  Null shows the module label,
     *                                                                       a string is appended as `Label > Title`,
     *                                                                       an array replaces the header.
     * @param  string|null  $description  The line under the title; null lets the page derive it from its action.
     */
    protected function render(string $page, array $props = [], string|array|null $title = null, ?string $description = null): Response
    {
        $header = app(MenuService::class)->pageHeader($this->moduleAlias, $title, $description);

        return Inertia::render($page, ['pageHeader' => $header] + $props);
    }
}
