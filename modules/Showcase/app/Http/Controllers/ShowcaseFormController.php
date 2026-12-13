<?php

namespace Modules\Showcase\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Showcase\Http\Requests\ProfileShowcaseRequest;
use Modules\Showcase\Http\Requests\WizardShowcaseRequest;
use Modules\Showcase\Support\ShowcaseProfile;

/**
 * The forms part of the showcase: layout and structure (sections, groups, tabs, steps, objects, lists), schema
 * mode and server validation, ending with a profile form that opens on a record sent by Laravel and a wizard, both
 * validated live (Precognition) by their FormRequest. Nothing is stored.
 */
class ShowcaseFormController extends Controller
{
    /** Module alias in the `modules` table: drives the page header. */
    protected ?string $moduleAlias = 'showcase';

    /**
     * Show the forms page: the choices of the profile form and the stored record it starts from.
     */
    public function index(): Response
    {
        return $this->render(
            'Showcase::Forms',
            [
                'options' => ShowcaseProfile::options(),
                'record' => ShowcaseProfile::record(),
                'memberSince' => ShowcaseProfile::MEMBER_SINCE,
                'limits' => [
                    'avatarMaxKb' => ProfileShowcaseRequest::AVATAR_MAX_KB,
                    'maxAttachments' => ProfileShowcaseRequest::MAX_ATTACHMENTS,
                ],
            ],
            __('messages.showcase.sections.forms.title'),
            __('messages.showcase.sections.forms.description'),
        );
    }

    /**
     * Accept a valid profile. A real form would store the cleaned "about" HTML; the showcase only reports its size.
     */
    public function store(ProfileShowcaseRequest $request): RedirectResponse
    {
        $about = $request->about();
        $message = __('messages.showcase.form.flash.saved');

        return redirect()->route('showcase.forms')->with('success', strtr(is_string($message) ? $message : '', [
            '{name}' => $request->profileName(),
            '{length}' => (string) mb_strlen($about),
        ]));
    }

    /**
     * Accept a finished wizard.
     */
    public function wizard(WizardShowcaseRequest $request): RedirectResponse
    {
        return redirect()->route('showcase.forms')->with('success', __('messages.showcase.form.flash.wizard'));
    }
}
