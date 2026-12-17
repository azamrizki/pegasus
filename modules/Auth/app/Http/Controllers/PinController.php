<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Services\PinService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Auth\Http\Requests\LockScreenRequest;
use Modules\Auth\Http\Requests\PinRequest;
use Modules\Auth\Services\AuthService;

/**
 * The PIN prompts of a signed-in operator: the confirm dialog of sensitive actions and the lock screen.
 */
class PinController extends Controller
{
    public function __construct(
        private readonly PinService $pinService,
        private readonly AuthService $authService,
    ) {}

    /**
     * Check the PIN of the confirm dialog (a JSON call); the sensitive request that follows may then run.
     */
    public function confirm(PinRequest $request, #[CurrentUser] Operator $operator): HttpResponse
    {
        $this->pinService
            ->confirm($operator, $request->string('pin')->toString(), $request);

        return response()->noContent();
    }

    /**
     * Show the lock screen, or go back to the dashboard when the screen is not locked.
     */
    public function show(Request $request, #[CurrentUser] Operator $operator): Response|RedirectResponse
    {
        $isLocked = $this->pinService
            ->isLocked($operator, $request);

        if (! $isLocked) {
            return redirect()->route('home');
        }

        return Inertia::render('Auth::Lock');
    }

    /**
     * Lock the screen and remember the page to return to. Refused without a PIN. A JSON call (the lock overlay of
     * an open page) gets a 204 and stays on its page; any other request goes to the lock screen page.
     */
    public function lock(LockScreenRequest $request, #[CurrentUser] Operator $operator): RedirectResponse|JsonResponse|HttpResponse
    {
        $locked = $this->pinService
            ->lock($operator, $request);

        if (! $locked) {
            return $request->expectsJson()
                ? response()->json(['message' => __('messages.auth.lock.noPin')], 422)
                : back()->with('error', __('messages.auth.lock.noPin'));
        }

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        $url = $request->string('url')->toString();

        if ($url !== '') {
            redirect()->setIntendedUrl($url);
        }

        return redirect()->route('auth.lock');
    }

    /**
     * Unlock with the PIN and return to the page that was open. Too many wrong PINs sign the operator out. A JSON
     * call gets the address to go on to (`redirect`): the remembered page, or the login page after a sign-out
     * (with a 401); a wrong PIN is a 422 either way.
     */
    public function unlock(PinRequest $request, #[CurrentUser] Operator $operator): RedirectResponse|JsonResponse
    {
        $unlocked = $this->pinService
            ->unlock($operator, $request->string('pin')->toString(), $request);

        if (! $unlocked) {
            $this->authService
                ->logout($request);

            $response = redirect()->route('auth.login')->withErrors(['username' => __('messages.auth.lock.signedOut')]);

            return $request->expectsJson()
                ? response()->json(['message' => __('messages.auth.lock.signedOut'), 'redirect' => route('auth.login')], 401)
                : $response;
        }

        $response = redirect()->intended(route('home'));

        return $request->expectsJson()
            ? response()->json(['redirect' => $response->getTargetUrl()])
            : $response;
    }
}
