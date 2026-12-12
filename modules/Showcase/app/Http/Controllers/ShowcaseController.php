<?php

namespace Modules\Showcase\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Showcase\Http\Requests\ElementShowcaseRequest;

/**
 * The showcase of the frontend library: the overview, the elements reference and the ui components, where every example is a real
 * component whose source is shown next to it. Examples that need a server post here. Nothing is stored.
 */
class ShowcaseController extends Controller
{
    /** Module alias in the `modules` table: drives the page header. */
    protected ?string $moduleAlias = 'showcase';

    /**
     * Show the overview: one card per section of the showcase.
     */
    public function index(): Response
    {
        return $this->render('Showcase::Index', [], __('messages.showcase.sections.overview.title'), __('messages.showcase.sections.overview.description'));
    }

    /**
     * Show the elements reference: every form element, one or more live examples each.
     */
    public function elements(): Response
    {
        return $this->render('Showcase::Elements', [], __('messages.showcase.sections.elements.title'), __('messages.showcase.sections.elements.description'));
    }

    /**
     * Show the ui components: the shadcn/ui port under components/ui, a few live examples per component.
     */
    public function ui(): Response
    {
        return $this->render('Showcase::Ui', [], __('messages.showcase.sections.ui.title'), __('messages.showcase.sections.ui.description'));
    }

    /**
     * Accept the keys an example sent once they pass the rules; report which ones the server checked.
     */
    public function submit(ElementShowcaseRequest $request): RedirectResponse
    {
        $message = __('messages.showcase.flash.accepted');

        return back()->with('success', strtr(is_string($message) ? $message : '', [
            '{fields}' => implode(', ', $request->checkedFields()),
        ]));
    }
}
