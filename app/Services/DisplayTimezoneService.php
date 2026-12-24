<?php

namespace App\Services;

use App\Models\Operator;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Throwable;

/**
 * The timezone dates are shown in, apart from the one they are stored in.
 *
 * Dates are stored in `app.timezone` (`APP_TIMEZONE`) and never move with the settings below. They are shown
 * in the display timezone: the signed-in operator's `timezone` preference (Settings > Preferences), else the
 * default display timezone of the Web Config page, else `app.timezone`. Without a signed-in operator (queue
 * workers, the console) the default applies. Values going out are converted storage → display, date-time
 * values an operator types (forms, table filters) display → storage. Date-only values are never converted.
 *
 * The resolved timezone is memoized per operator; bind the service as `scoped` so the memo lives for one request.
 */
final class DisplayTimezoneService
{
    /** Preference key of the operator's own display timezone. */
    public const PREFERENCE_KEY = 'timezone';

    /** The format every serialized date-time takes. */
    public const FORMAT = 'Y-m-d H:i:s';

    /** Casts whose values are a moment in time (date-only casts are left out on purpose). */
    private const DATETIME_CASTS = ['datetime', 'immutable_datetime'];

    /**
     * Display timezone per operator id (0 = nobody signed in).
     *
     * @var array<int, string>
     */
    private array $memo = [];

    /**
     * Date-time attributes per model class or morph alias.
     *
     * @var array<string, list<string>>
     */
    private array $datetimeMemo = [];

    public function __construct(
        private readonly PreferenceService $preferenceService,
        private readonly SettingService $settingService,
        private readonly AuthFactory $authFactory,
        private readonly ConfigRepository $configRepository,
    ) {}

    /**
     * The timezone dates are stored in: `app.timezone`.
     */
    public function storageTimezone(): string
    {
        $timezone = $this->configRepository
            ->get('app.timezone');

        return is_string($timezone) && self::isValid($timezone) ? $timezone : 'UTC';
    }

    /**
     * The display timezone of operators who did not choose one: the Web Config default, else `app.timezone`.
     */
    public function defaultTimezone(): string
    {
        $stored = $this->settingService
            ->get('timezone');

        return is_string($stored) && self::isValid($stored) ? $stored : $this->storageTimezone();
    }

    /**
     * The operator's own display timezone, null when they follow the default (or the stored one is not valid).
     */
    public function preferredTimezone(Operator $operator): ?string
    {
        $preferred = $this->preferenceService
            ->get($operator, self::PREFERENCE_KEY);

        return $preferred !== null && self::isValid($preferred) ? $preferred : null;
    }

    /**
     * The display timezone of the signed-in operator, or the default without one.
     */
    public function timezone(): string
    {
        $operator = $this->operator();

        if ($operator === null) {
            return $this->memo[0] ??= $this->defaultTimezone();
        }

        return $this->memo[$operator->id] ??= $this->preferredTimezone($operator) ?? $this->defaultTimezone();
    }

    /**
     * Drop the memo, after the operator's preference or the Web Config default changed.
     */
    public function forget(): void
    {
        $this->memo = [];
    }

    /**
     * Whether a string is a timezone identifier PHP knows.
     */
    public static function isValid(string $timezone): bool
    {
        return in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true);
    }

    /**
     * A moment in the display timezone.
     */
    public function toDisplay(DateTimeInterface $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->setTimezone($this->timezone());
    }

    /**
     * A moment as text in the display timezone (`Y-m-d H:i:s` by default), null for null.
     *
     * @return ($date is null ? null : string)
     */
    public function format(?DateTimeInterface $date, string $format = self::FORMAT): ?string
    {
        return $date === null ? null : $this->toDisplay($date)->format($format);
    }

    /**
     * A Unix timestamp as text in the display timezone.
     */
    public function formatTimestamp(int|float $timestamp, string $format = self::FORMAT): string
    {
        return CarbonImmutable::createFromTimestamp($timestamp, $this->timezone())->format($format);
    }

    /**
     * A stored date-time value (an audit snapshot, a raw column) as `Y-m-d H:i:s` in the display timezone. Plain
     * text (`Y-m-d H:i:s`) is in the storage timezone; text with an offset or `Z` (ISO-8601, as older audit rows
     * hold it) keeps its own. Anything that does not parse as a date is returned as it is.
     */
    public function fromStored(mixed $value): mixed
    {
        $moment = $this->parseStored($value);

        return $moment === null ? $value : $this->format($moment);
    }

    /**
     * A stored date-time value (see {@see self::fromStored()}) as `Y-m-d H:i:s` in the storage timezone, for a
     * value that goes back to the database (a restore from the history). Anything else is returned as it is.
     */
    public function normalizeStored(mixed $value): mixed
    {
        $moment = $this->parseStored($value);

        return $moment === null ? $value : $moment->setTimezone($this->storageTimezone())->format(self::FORMAT);
    }

    /**
     * A date-time an operator typed (in the display timezone) as `Y-m-d H:i:s` in the storage timezone, for a
     * query or a save. Text with an explicit offset keeps it; null, empty text and text that is not a date
     * give null.
     */
    public function toStorage(DateTimeInterface|string|null $value): ?string
    {
        $moment = $this->parseInput($value);

        return $moment?->setTimezone($this->storageTimezone())->format(self::FORMAT);
    }

    /**
     * The storage-timezone bounds of a day in the display timezone (`Y-m-d`): its first moment and the first
     * moment of the next day, for a `>=` / `<` query on a date-time column.
     *
     * @return array{0: string, 1: string}
     */
    public function dayBounds(string $date): array
    {
        $start = CarbonImmutable::parse($date, $this->timezone())->startOfDay();

        return [
            $start->setTimezone($this->storageTimezone())->format(self::FORMAT),
            $start->addDay()->setTimezone($this->storageTimezone())->format(self::FORMAT),
        ];
    }

    /**
     * The attributes of a model whose values are a moment in time: its `datetime` casts and its timestamps.
     * Accepts a model class, a morph alias or an instance; anything else has none.
     *
     * @param  Model|class-string<Model>|string  $model
     * @return list<string>
     */
    public function datetimeAttributes(Model|string $model): array
    {
        if (is_string($model)) {
            if (isset($this->datetimeMemo[$model])) {
                return $this->datetimeMemo[$model];
            }

            $class = Relation::getMorphedModel($model) ?? $model;

            return $this->datetimeMemo[$model] = class_exists($class) && is_subclass_of($class, Model::class)
                ? $this->datetimeAttributes(new $class)
                : [];
        }

        $attributes = $model->usesTimestamps() ? array_filter([$model->getCreatedAtColumn(), $model->getUpdatedAtColumn()]) : [];

        foreach ($model->getCasts() as $attribute => $cast) {
            if (in_array(strtolower(explode(':', $cast, 2)[0]), self::DATETIME_CASTS, true)) {
                $attributes[] = $attribute;
            }
        }

        return array_values(array_unique(array_map(strval(...), $attributes)));
    }

    /**
     * The values of a snapshot (attribute => value) with its date-time attributes shown in the display timezone.
     *
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $datetimeAttributes
     * @return array<array-key, mixed>
     */
    public function displaySnapshot(array $values, array $datetimeAttributes): array
    {
        foreach ($datetimeAttributes as $attribute) {
            if (array_key_exists($attribute, $values)) {
                $values[$attribute] = $this->fromStored($values[$attribute]);
            }
        }

        return $values;
    }

    /**
     * A stored date-time value as a moment, null when it is not one.
     */
    private function parseStored(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', $value) !== 1) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, $this->storageTimezone());
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * A date-time typed in the display timezone as a moment, null when it is empty or not a date.
     */
    private function parseInput(DateTimeInterface|string|null $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, $this->timezone());
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The signed-in operator, null without one or where no session guard can tell (the console).
     */
    private function operator(): ?Operator
    {
        try {
            $user = $this->authFactory
                ->guard()
                ->user();
        } catch (Throwable) {
            return null;
        }

        return $user instanceof Operator ? $user : null;
    }
}
