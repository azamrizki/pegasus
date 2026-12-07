<?php

namespace App\Http\Controllers;

use App\Services\MenuService;
use App\Support\LangCatalog;
use Illuminate\Http\JsonResponse;

/**
 * Global API: data that rarely changes (module tree, message catalogs),
 * served as cached JSON. The frontend fetches it once at boot instead of
 * receiving it on every Inertia response.
 */
class ApiController extends Controller
{
    public function __construct(
        private readonly MenuService $menuService,
        private readonly LangCatalog $langCatalog,
    ) {}

    /**
     * Module groups and the module tree used to render the sidebar.
     */
    public function modules(): JsonResponse
    {
        $tree = $this->menuService
            ->tree();

        return response()->json($tree);
    }

    /**
     * UI message catalogs for every supported locale. Public, so the login
     * page renders translated before sign-in.
     */
    public function lang(): JsonResponse
    {
        $catalogs = $this->langCatalog
            ->all();

        return response()->json($catalogs);
    }
}
