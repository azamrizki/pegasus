<?php

namespace Modules\WebConfig\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\WebConfig\Http\Requests\UpdateWebConfigRequest;
use Modules\WebConfig\Services\WebConfigService;

/**
 * Runtime settings page: maintenance mode, IP access lists, default locale and timezone.
 */
class WebConfigController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'web-config';

    public function __construct(
        private readonly WebConfigService $webConfigService,
    ) {}

    /**
     * Show the settings page.
     */
    public function index(Request $request): Response
    {
        $page = $this->webConfigService
            ->page($request->ip());

        return $this->render('WebConfig::Index', $page);
    }

    /**
     * Save whichever settings the card sent and return to the page.
     */
    public function update(UpdateWebConfigRequest $request): RedirectResponse
    {
        $this->webConfigService
            ->update($request->settings());

        return back()->with('success', __('messages.webConfig.saved'));
    }
}
