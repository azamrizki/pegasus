<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\CurrentPasswordRequest;
use App\Http\Requests\Settings\DeleteAccountRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdatePreferencesRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Models\Operator;
use App\Services\ActivityLogService;
use App\Services\DeviceSessionService;
use App\Services\ProfileService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The signed-in operator's own settings: profile, password, preferences, device sessions and
 * deleting the account. Two-factor management lives in the Auth module. The profile and
 * preferences pages read the operator and the preferences from the shared props.
 */
class SettingsController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly DeviceSessionService $deviceSessionService,
        private readonly ActivityLogService $activityLogService,
    ) {}

    /**
     * Show the profile form and the delete-account card.
     */
    public function profile(#[CurrentUser] Operator $operator): Response
    {
        return $this->page('settings/Profile', ['canDeleteAccount' => $operator->can_delete !== false]);
    }

    /**
     * Save the profile.
     */
    public function updateProfile(UpdateProfileRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->profileService
            ->updateProfile($operator, $request->profileData());

        return back()->with('success', __('messages.settings.profile.updated'));
    }

    /**
     * Archive the operator's own account and sign them out.
     */
    public function destroyAccount(DeleteAccountRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->profileService
            ->deleteAccount($operator, $request->session());

        return redirect()->route('auth.login')->with('success', __('messages.settings.account.deleted'));
    }

    /**
     * Show the change-password form.
     */
    public function password(): Response
    {
        return $this->page('settings/Password');
    }

    /**
     * Change the password. Other devices are signed out on their next request.
     */
    public function updatePassword(UpdatePasswordRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->profileService
            ->updatePassword($operator, $request->string('password')->toString());

        return back()->with('success', __('messages.settings.password.updated'));
    }

    /**
     * Show the theme, language and timezone choices.
     */
    public function preferences(#[CurrentUser] Operator $operator): Response
    {
        $timezoneOptions = $this->profileService
            ->timezoneOptions($operator);

        return $this->page('settings/Preferences', ['themes' => ProfileService::THEMES, ...$timezoneOptions]);
    }

    /**
     * Store any subset of the preferences, then return to the page the change came from. A new
     * locale applies on that very response, its `translations` once prop included.
     */
    public function updatePreferences(UpdatePreferencesRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->profileService
            ->updatePreferences($operator, $request->preferences(), $request->session());

        return back();
    }

    /**
     * Show the devices signed in to the account and the recent sign-in attempts.
     */
    public function sessions(Request $request, #[CurrentUser] Operator $operator): Response
    {
        $sessions = $this->deviceSessionService
            ->forRequest($request);

        $loginHistory = $this->activityLogService
            ->loginHistory($operator->id);

        return $this->page('settings/Sessions', [
            'sessions' => $sessions,
            'loginHistory' => $loginHistory,
        ]);
    }

    /**
     * Sign out one other device.
     */
    public function destroySession(CurrentPasswordRequest $request, string $key): RedirectResponse
    {
        $this->deviceSessionService
            ->revoke($request, $key);

        return back()->with('success', __('messages.settings.sessions.revoked'));
    }

    /**
     * Sign out every device except this one.
     */
    public function destroyOtherSessions(CurrentPasswordRequest $request): RedirectResponse
    {
        $this->deviceSessionService
            ->revokeOthers($request, $request->string('current_password')->toString());

        return back()->with('success', __('messages.settings.sessions.revokedAll'));
    }

    /**
     * Render a settings page under the "Settings" header: these pages have no row in the `modules` table.
     *
     * @param  array<string, mixed>  $props
     */
    private function page(string $component, array $props = []): Response
    {
        return $this->render($component, $props, ['label' => __('messages.settings.title'), 'icon' => 'tabler:settings'], __('messages.settings.description'));
    }
}
