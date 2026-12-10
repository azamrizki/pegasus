<?php

namespace App\Http\Controllers;

use App\Http\Requests\DemoFormRequest;
use App\Http\Requests\DemoWizardRequest;
use App\Support\DemoProfile;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * The form demo: every element of the form kit in one profile form validated by Laravel (live through
 * Precognition), plus a three-step wizard built from a schema. Nothing is stored.
 */
class DemoFormController extends Controller
{
    /**
     * Show the demo page: the choices of the fields and the stored profile the form starts from.
     */
    public function index(): Response
    {
        return $this->render(
            'DemoForm',
            [
                'options' => DemoProfile::options(),
                'record' => DemoProfile::record(),
                'memberSince' => DemoProfile::MEMBER_SINCE,
                'wizard' => DemoProfile::wizard(),
                'limits' => [
                    'avatarMaxKb' => DemoFormRequest::AVATAR_MAX_KB,
                    'maxAttachments' => DemoFormRequest::MAX_ATTACHMENTS,
                    'maxSeats' => DemoWizardRequest::MAX_SEATS,
                ],
            ],
            ['label' => __('messages.demoForm.title'), 'icon' => 'tabler:clipboard-list'],
        );
    }

    /**
     * Accept a valid profile. A real form would store the cleaned "about" HTML; the demo only reports its size.
     */
    public function store(DemoFormRequest $request): RedirectResponse
    {
        $about = $request->about();
        $message = __('messages.demoForm.flash.saved');

        return redirect()->route('demo.form')->with('success', strtr(is_string($message) ? $message : '', [
            '{name}' => $request->profileName(),
            '{length}' => (string) mb_strlen($about),
        ]));
    }

    /**
     * Accept a finished wizard.
     */
    public function wizard(DemoWizardRequest $request): RedirectResponse
    {
        return redirect()->route('demo.form')->with('success', __('messages.demoForm.flash.wizard'));
    }
}
