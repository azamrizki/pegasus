<?php

namespace Modules\Showcase\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Response;
use Modules\Showcase\Services\TransactionService;

/**
 * The blocks part of the showcase: the chart components, a dashboard put together from the real pieces, the auth
 * layouts and the sidebar options, each the shadcn block it replaces. The dashboard's table reads the transactions
 * of the table part.
 */
class ShowcaseBlockController extends Controller
{
    /** Module alias in the `modules` table: drives the page header. */
    protected ?string $moduleAlias = 'showcase';

    public function __construct(
        private readonly TransactionService $transactionService,
    ) {}

    /**
     * Show the blocks page with today's figures for the dashboard's stat cards.
     */
    public function index(): Response
    {
        $stats = $this->transactionService
            ->stats();

        return $this->render('Showcase::Blocks', ['stats' => $stats], __('messages.showcase.sections.blocks.title'), __('messages.showcase.sections.blocks.description'));
    }
}
