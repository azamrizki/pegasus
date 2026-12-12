<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Services\PinService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Auth\Http\Requests\RemovePinRequest;
use Modules\Auth\Http\Requests\UpdateLockAfterRequest;
use Modules\Auth\Http\Requests\UpdatePinRequest;

/**
 * The PIN on the settings page: set or change it, remove it (both confirmed with the current password),
 * and choose after how many idle minutes the screen locks itself.
 */
class PinSettingsController extends Controller
{
    public function __construct(
        private readonly PinService $pinService,
    ) {}

    /**
     * Show whether a PIN is set and the auto-lock choice.
     */
    public function show(#[CurrentUser] Operator $operator): Response
    {
        $hasPin = $this->pinService
            ->hasPin($operator);
        $lockAfter = $this->pinService
            ->lockAfter($operator);

        return $this->render('settings/Pin', [
            'hasPin' => $hasPin,
            'lockAfter' => $lockAfter,
            'lockAfterOptions' => PinService::LOCK_AFTER_OPTIONS,
        ], ['label' => __('messages.settings.title'), 'icon' => 'tabler:settings'], __('messages.settings.description'));
    }

    /**
     * Set or change the PIN.
     */
    public function update(UpdatePinRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->pinService
            ->set($operator, $request->string('pin')->toString());

        return redirect()->route('settings.pin')->with('success', __('messages.settings.pin.saved'));
    }

    /**
     * Remove the PIN.
     */
    public function destroy(RemovePinRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->pinService
            ->remove($operator, $request);

        return redirect()->route('settings.pin')->with('success', __('messages.settings.pin.removed'));
    }

    /**
     * Store after how many idle minutes the screen locks itself.
     */
    public function lockAfter(UpdateLockAfterRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->pinService
            ->setLockAfter($operator, $request->integer('lock_after'));

        return redirect()->route('settings.pin')->with('success', __('messages.settings.pin.lockSaved'));
    }
}
