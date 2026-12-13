<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Auth\Http\Requests\DisableTwoFactorRequest;
use Modules\Auth\Http\Requests\TwoFactorCodeRequest;
use Modules\Auth\Services\TwoFactorService;

/**
 * Two-factor management on the settings page: enable (a fresh secret), confirm with the first
 * code (the recovery codes are then shown once), cancel an unconfirmed enrollment, and disable
 * with the current password.
 */
class TwoFactorSettingsController extends Controller
{
    /** Session flash carrying the recovery codes to the page right after the confirmation. */
    private const RECOVERY_CODES_FLASH = 'twoFactorRecoveryCodes';

    public function __construct(
        private readonly TwoFactorService $twoFactorService,
    ) {}

    /**
     * Show the 2FA state: enabled, an enrollment waiting for its first code, or off.
     */
    public function show(Request $request, #[CurrentUser] Operator $operator): Response
    {
        $recoveryCodes = $request->session()->get(self::RECOVERY_CODES_FLASH);
        $isEnrolled = $this->twoFactorService
            ->isEnrolled($operator);
        $isRequired = $this->twoFactorService
            ->isRequired($operator);
        $pendingEnrollment = $this->twoFactorService
            ->pendingEnrollment($operator);
        $unusedRecoveryCodes = $this->twoFactorService
            ->recoveryCodes($operator);

        return $this->render('settings/TwoFactor', [
            'enabled' => $isEnrolled,
            'required' => $isRequired,
            'setup' => $pendingEnrollment,
            'recoveryCodes' => is_array($recoveryCodes) ? array_values(array_filter($recoveryCodes, is_string(...))) : null,
            'recoveryCodesLeft' => count($unusedRecoveryCodes),
        ], ['label' => __('messages.settings.title'), 'icon' => 'tabler:settings'], __('messages.settings.description'));
    }

    /**
     * Start an enrollment with a fresh secret.
     */
    public function enable(#[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->twoFactorService
            ->beginEnrollment($operator);

        return redirect()->route('settings.two-factor');
    }

    /**
     * Confirm the enrollment with the first authenticator code and hand the recovery codes to the
     * next page view only.
     */
    public function confirm(TwoFactorCodeRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->twoFactorService
            ->confirm($operator, $request->string('code')->toString(), $request);

        $recoveryCodes = $this->twoFactorService
            ->recoveryCodes($operator);

        return redirect()->route('settings.two-factor')
            ->with(self::RECOVERY_CODES_FLASH, $recoveryCodes)
            ->with('success', __('messages.settings.2fa.confirmed'));
    }

    /**
     * Drop an enrollment that was never confirmed.
     */
    public function cancel(#[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->twoFactorService
            ->cancelEnrollment($operator);

        return redirect()->route('settings.two-factor');
    }

    /**
     * Switch 2FA off.
     */
    public function disable(DisableTwoFactorRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->twoFactorService
            ->disable($operator);

        return redirect()->route('settings.two-factor')->with('success', __('messages.settings.2fa.disabled'));
    }
}
