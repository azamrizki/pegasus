<?php

namespace App\Services;

use App\Actions\Profile\DeleteOperatorAccount;
use App\Actions\Profile\UpdateOperatorPassword;
use App\Actions\Profile\UpdateOperatorProfile;
use App\Models\Operator;
use DateTimeZone;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Validation\ValidationException;

/**
 * The signed-in operator's own account: profile details, password, preferences and deleting the account.
 *
 * Attribute changes are audited by the model's LogsActivity trait. A password change signs the other
 * devices out on their next request (the `AuthenticateSession` middleware compares password hashes),
 * while the device that made the change gets the new hash stored after its response.
 *
 * @phpstan-type ProfileData array{fullname: string, email: string|null, phone: string|null}
 */
final readonly class ProfileService
{
    /** Preference keys the settings accept. */
    public const PREFERENCE_KEYS = ['locale', 'theme', DisplayTimezoneService::PREFERENCE_KEY];

    /** Values of the `theme` preference. */
    public const THEMES = ['light', 'dark', 'system'];

    /** Session key the SetLocale middleware reads after the operator's stored preference. */
    public const SESSION_LOCALE = 'locale';

    public function __construct(
        private UpdateOperatorProfile $updateOperatorProfile,
        private UpdateOperatorPassword $updateOperatorPassword,
        private DeleteOperatorAccount $deleteOperatorAccount,
        private PreferenceService $preferenceService,
        private DisplayTimezoneService $displayTimezoneService,
        private AuthFactory $authFactory,
        private Translator $translator,
    ) {}

    /**
     * Save the operator's full name, email and phone. The username cannot change.
     *
     * @param  ProfileData  $data
     */
    public function updateProfile(Operator $operator, array $data): void
    {
        $this->updateOperatorProfile
            ->handle($operator, $data);
    }

    /**
     * Replace the operator's password; the current one was already checked by the request.
     */
    public function updatePassword(Operator $operator, string $password): void
    {
        $this->updateOperatorPassword
            ->handle($operator, $password);
    }

    /**
     * Store the given preferences; a null value removes the preference, so it follows its default (a null
     * `timezone` shows dates in the default display timezone again). A new `locale` also goes into the
     * session, so SetLocale applies it on the very next request (and keeps it should the stored preference
     * be unreadable).
     *
     * @param  array<string, string|null>  $preferences  Validated `key => value` pairs, any subset of {@see self::PREFERENCE_KEYS}.
     */
    public function updatePreferences(Operator $operator, array $preferences, Session $session): void
    {
        foreach ($preferences as $key => $value) {
            if ($value === null) {
                $this->preferenceService
                    ->forget($operator, $key);
            } else {
                $this->preferenceService
                    ->set($operator, $key, $value);
            }
        }

        if (array_key_exists(DisplayTimezoneService::PREFERENCE_KEY, $preferences)) {
            $this->displayTimezoneService
                ->forget();
        }

        if (isset($preferences['locale'])) {
            $session->put(self::SESSION_LOCALE, $preferences['locale']);
        }
    }

    /**
     * The timezone choices of the preferences page: every identifier, the operator's own choice (null when
     * they follow the default) and the default display timezone they follow then.
     *
     * @return array{timezones: list<string>, timezone: string|null, defaultTimezone: string}
     */
    public function timezoneOptions(Operator $operator): array
    {
        $preferred = $this->displayTimezoneService
            ->preferredTimezone($operator);
        $default = $this->displayTimezoneService
            ->defaultTimezone();

        return [
            'timezones' => DateTimeZone::listIdentifiers(),
            'timezone' => $preferred,
            'defaultTimezone' => $default,
        ];
    }

    /**
     * Archive the operator's own account and end the session. An account flagged as undeletable
     * (`can_delete` off) is refused; the password was already checked by the request.
     *
     * @throws ValidationException
     */
    public function deleteAccount(Operator $operator, Session $session): void
    {
        if ($operator->can_delete === false) {
            $message = $this->translator
                ->get('messages.settings.account.protected');

            throw ValidationException::withMessages([
                'password' => $message,
            ]);
        }

        $this->deleteOperatorAccount
            ->handle($operator);

        $this->authFactory
            ->guard('web')
            ->logout();

        $session->invalidate();
        $session->regenerateToken();
    }
}
