<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * The made-up profile behind the form demo (/demo/form): the choices of its fields and the record the form
 * starts from, to show that a form opens on data sent by Laravel. Nothing is stored. The choice values are
 * the allow-lists the demo FormRequests validate against.
 *
 * @phpstan-type DemoChoice array{value: string, label: string, description?: string, group?: string}
 * @phpstan-type DemoExistingFile array{value: string, name: string, size: int, mime: string}
 */
final class DemoProfile
{
    /** Country code => name. */
    public const COUNTRIES = [
        'ID' => 'Indonesia',
        'MY' => 'Malaysia',
        'SG' => 'Singapore',
        'TH' => 'Thailand',
        'VN' => 'Vietnam',
    ];

    /** City slug => [name, country code]. */
    public const CITIES = [
        'jakarta' => ['Jakarta', 'ID'],
        'bandung' => ['Bandung', 'ID'],
        'surabaya' => ['Surabaya', 'ID'],
        'kuala-lumpur' => ['Kuala Lumpur', 'MY'],
        'penang' => ['Penang', 'MY'],
        'singapore' => ['Singapore', 'SG'],
        'bangkok' => ['Bangkok', 'TH'],
        'chiang-mai' => ['Chiang Mai', 'TH'],
        'hanoi' => ['Hanoi', 'VN'],
        'ho-chi-minh' => ['Ho Chi Minh City', 'VN'],
    ];

    /** Skill slug => name. */
    public const SKILLS = [
        'laravel' => 'Laravel',
        'svelte' => 'Svelte',
        'typescript' => 'TypeScript',
        'tailwind' => 'Tailwind CSS',
        'postgres' => 'PostgreSQL',
        'redis' => 'Redis',
        'docker' => 'Docker',
        'pest' => 'Pest',
    ];

    public const PLANS = ['free', 'pro', 'team'];

    public const CHANNELS = ['email', 'sms', 'push', 'whatsapp'];

    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public const RELATIONS = ['family', 'friend', 'colleague'];

    /** Tags offered while typing; any other tag is allowed too. */
    public const TAG_SUGGESTIONS = ['remote', 'mentor', 'open-source', 'speaker', 'freelance'];

    /** When the demo record was created, shown read-only. */
    public const MEMBER_SINCE = '2024-03-18 10:24:00';

    /** The file the demo record already stores, kept as it is when the form sends its path back. */
    public const EXISTING_ATTACHMENT = 'demo/attachments/portfolio.pdf';

    /**
     * The choices of every field, labels in the active locale.
     *
     * @return array{
     *     countries: list<DemoChoice>,
     *     cities: list<DemoChoice>,
     *     skills: list<DemoChoice>,
     *     plans: list<DemoChoice>,
     *     channels: list<DemoChoice>,
     *     days: list<DemoChoice>,
     *     relations: list<DemoChoice>,
     *     tagSuggestions: list<string>,
     *     attachments: list<DemoExistingFile>
     * }
     */
    public static function options(): array
    {
        $cities = [];

        foreach (self::CITIES as $value => [$label, $country]) {
            $cities[] = ['value' => $value, 'label' => $label, 'group' => self::COUNTRIES[$country]];
        }

        return [
            'countries' => self::choices(self::COUNTRIES),
            'cities' => $cities,
            'skills' => self::choices(self::SKILLS),
            'plans' => array_map(fn (string $plan): array => [
                'value' => $plan,
                'label' => self::translate("messages.demoForm.plans.{$plan}.label"),
                'description' => self::translate("messages.demoForm.plans.{$plan}.description"),
            ], self::PLANS),
            'channels' => self::translated(self::CHANNELS, 'channels'),
            'days' => self::translated(self::DAYS, 'days'),
            'relations' => self::translated(self::RELATIONS, 'relations'),
            'tagSuggestions' => self::TAG_SUGGESTIONS,
            'attachments' => [[
                'value' => self::EXISTING_ATTACHMENT,
                'name' => 'portfolio.pdf',
                'size' => 248_320,
                'mime' => 'application/pdf',
            ]],
        ];
    }

    /**
     * The stored profile the big form starts from; dates as `Y-m-d` / `Y-m-d H:i:s` strings.
     *
     * @return array<string, mixed>
     */
    public static function record(): array
    {
        $today = CarbonImmutable::today();

        return [
            'name' => 'Ayu Lestari',
            'email' => 'ayu.lestari@example.com',
            'website' => 'https://ayu.example.com',
            'age' => 29,
            'bio' => 'Backend developer who enjoys clean APIs and quiet dashboards.',
            'change_password' => false,
            'password' => '',
            'password_confirmation' => '',
            'country' => 'ID',
            'city' => 'bandung',
            'skills' => ['laravel', 'svelte'],
            'tags' => ['remote', 'mentor'],
            'plan' => 'pro',
            'channels' => ['email'],
            'days' => ['mon', 'wed', 'fri'],
            'newsletter' => true,
            'terms' => false,
            'experience' => 6,
            'salary_range' => [15, 30],
            'birth_date' => '1997-04-12',
            'leave_start' => $today->addDays(14)->toDateString(),
            'leave_end' => $today->addDays(18)->toDateString(),
            'meeting_time' => '09:30',
            'publish_at' => $today->addDay()->setTime(8, 0)->toDateTimeString(),
            'pin' => '',
            'voucher' => '',
            'avatar' => null,
            'attachments' => [self::EXISTING_ATTACHMENT],
            'about' => '<p>I build <strong>Laravel</strong> back ends and <em>Svelte</em> dashboards.</p>',
            'address' => ['street' => 'Jl. Braga No. 12', 'city' => 'Bandung', 'postal_code' => '40111'],
            'contacts' => [['name' => 'Rizky Pratama', 'email' => 'rizky@example.com', 'relation' => 'colleague']],
            'source' => 'demo',
        ];
    }

    /**
     * The values the wizard starts from.
     *
     * @return array{name: string, email: string, plan: string, seats: int, agree: bool}
     */
    public static function wizard(): array
    {
        return ['name' => '', 'email' => '', 'plan' => 'pro', 'seats' => 5, 'agree' => false];
    }

    /**
     * Choices whose label is a proper name.
     *
     * @param  array<string, string>  $names
     * @return list<DemoChoice>
     */
    private static function choices(array $names): array
    {
        $choices = [];

        foreach ($names as $value => $label) {
            $choices[] = ['value' => (string) $value, 'label' => $label];
        }

        return $choices;
    }

    /**
     * Choices labelled from `messages.demoForm.<section>.<value>`.
     *
     * @param  list<string>  $values
     * @return list<DemoChoice>
     */
    private static function translated(array $values, string $section): array
    {
        return array_map(fn (string $value): array => [
            'value' => $value,
            'label' => self::translate("messages.demoForm.{$section}.{$value}"),
        ], $values);
    }

    /**
     * A translated line as a string, the key when it is missing.
     */
    private static function translate(string $key): string
    {
        $line = __($key);

        return is_string($line) ? $line : $key;
    }
}
