<?php

use App\Events\NotificationCreated;
use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\Operator;
use App\Models\OperatorLog;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function notificationActor(array $permissions): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

/**
 * A notification row, global unless an operator is given.
 *
 * @param  array<string, mixed>  $attributes
 */
function monitoredNotification(?Operator $recipient = null, array $attributes = []): Notification
{
    return Notification::query()->create([
        'type' => 'info',
        'title' => 'Hello',
        'target' => $recipient ? Notification::TARGET_OPERATOR : Notification::TARGET_GLOBAL,
        'operator_id' => $recipient?->id,
        ...$attributes,
    ]);
}

/**
 * Record that the operator read the notification.
 */
function readBy(Notification $notification, Operator $operator): void
{
    NotificationRead::query()->create(['notification_id' => $notification->id, 'operator_id' => $operator->id, 'read_at' => now()]);
}

/**
 * The notification table JSON rows keyed by title.
 *
 * @return array<string, array<string, mixed>>
 */
function notificationTableRows(TestResponse $response): array
{
    return collect($response->json('data.data'))->keyBy('title')->all();
}

/**
 * A valid compose form, merged with overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function composeForm(array $overrides = []): array
{
    return [
        'type' => 'alert',
        'title' => 'Maintenance tonight',
        'description' => 'The app is down from 22:00.',
        'icon' => 'tabler:tool',
        'link' => '/operator',
        'target' => 'all',
        ...$overrides,
    ];
}

describe('index', function () {
    it('renders the monitoring page with its figures', function () {
        $actor = notificationActor(['notification.read']);
        $global = monitoredNotification();
        monitoredNotification($actor, ['type' => 'alert']);
        readBy($global, $actor);

        $this->actingAs($actor)
            ->get(route('notification.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notification::Index')
                ->has('pageHeader')
                ->where('recipients', 1)
                ->where('stats.total', 2)
                ->where('stats.global_read_rate', 100)
                ->where('stats.global_fully_read', 1)
                ->where('stats.operator_unread', 1)
                ->where('stats.by_type', [['type' => 'alert', 'count' => 1], ['type' => 'info', 'count' => 1]]));
    });

    it('forbids an operator without notification.read', function () {
        $this->actingAs(notificationActor(['operator.read']))->get(route('notification.index'))->assertForbidden();
    });

    it('sends guests to the sign-in page', function () {
        $this->get(route('notification.index'))->assertRedirect(route('auth.login'));
    });
});

describe('table', function () {
    it('returns rows with their recipient, read count and audience size', function () {
        $actor = notificationActor(['notification.read']);
        $recipient = Operator::factory()->create(['fullname' => 'Jane Doe']);
        $global = monitoredNotification(attributes: ['title' => 'Global']);
        monitoredNotification($recipient, ['title' => 'Targeted']);
        readBy($global, $actor);

        $rows = notificationTableRows($this->actingAs($actor)->getJson(route('notification.table'))->assertOk()->assertJsonPath('success', true));

        expect($rows['Global'])->toMatchArray(['target' => 'global', 'recipient' => null, 'reads_count' => 1, 'audience' => 2, 'icon' => 'tabler:info-circle'])
            ->and($rows['Targeted'])->toMatchArray(['target' => 'operator', 'recipient' => 'Jane Doe', 'reads_count' => 0, 'audience' => 1]);
    });

    it('filters by type, audience, search and outstanding readers', function () {
        $actor = notificationActor(['notification.read']);
        $recipient = Operator::factory()->create();
        $fullyRead = monitoredNotification(attributes: ['title' => 'Fully read']);
        readBy($fullyRead, $actor);
        readBy($fullyRead, $recipient);
        monitoredNotification(attributes: ['title' => 'Half read', 'type' => 'alert']);
        $targetedRead = monitoredNotification($recipient, ['title' => 'Targeted read', 'description' => 'deploy done']);
        readBy($targetedRead, $recipient);
        monitoredNotification($recipient, ['title' => 'Targeted unread']);

        $titles = fn (array $query): array => array_keys(notificationTableRows($this->actingAs($actor)->getJson(route('notification.table', $query))));

        expect($titles(['type' => 'alert']))->toBe(['Half read'])
            ->and($titles(['target' => 'operator', 'sortColumn' => 'title', 'sortDir' => 'asc']))->toBe(['Targeted read', 'Targeted unread'])
            ->and($titles(['search' => 'deploy']))->toBe(['Targeted read'])
            ->and($titles(['state' => 'unread', 'sortColumn' => 'title', 'sortDir' => 'asc']))->toBe(['Half read', 'Targeted unread']);
    });

    it('rejects an unknown audience filter', function () {
        $this->actingAs(notificationActor(['notification.read']))
            ->getJson(route('notification.table', ['target' => 'everyone']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target');
    });

    it('forbids an operator without notification.read', function () {
        $this->actingAs(notificationActor([]))->getJson(route('notification.table'))->assertForbidden();
    });

    it('reports the unfiltered row count only while a search or filter is active', function (array $query, ?int $unfiltered) {
        $actor = notificationActor(['notification.read']);
        readBy(monitoredNotification(attributes: ['title' => 'Read']), $actor);
        monitoredNotification(attributes: ['title' => 'Unread', 'type' => 'alert']);

        $this->actingAs($actor)
            ->getJson(route('notification.table', $query))
            ->assertJsonPath('data.total', $unfiltered === null ? 2 : 1)
            ->assertJsonPath('summary.unfiltered', $unfiltered);
    })->with([
        'no filter' => [[], null],
        'outstanding readers' => [['state' => 'unread'], 2],
        'type' => [['type' => 'alert'], 2],
    ]);
});

describe('export', function () {
    it('streams the matching notifications with their read progress', function () {
        $actor = notificationActor(['notification.read']);
        monitoredNotification(attributes: ['title' => 'Exported']);

        $response = $this->actingAs($actor)->get(route('notification.export', ['format' => 'csv']))->assertOk();
        $lines = preg_split('/\r?\n/', trim(substr($response->streamedContent(), 3))) ?: [];
        $rows = array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), $lines);

        expect($rows)->toHaveCount(2)
            ->and($rows[0])->toBe(['When', 'Type', 'Title', 'Audience', 'Read'])
            ->and(array_slice($rows[1], 1))->toBe(['info', 'Exported', 'Global', '0 / 1']);
    });
});

describe('stats', function () {
    it('returns the figures as JSON', function () {
        monitoredNotification();

        $this->actingAs(notificationActor(['notification.read']))
            ->getJson(route('notification.stats'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('recipients', 1)
            ->assertJsonPath('stats.global_pending', 1)
            ->assertJsonPath('stats.last_24h', 1);
    });
});

describe('show', function () {
    it('lists who has read the notification and who has not', function () {
        $actor = notificationActor(['notification.read']);
        $reader = Operator::factory()->create(['username' => 'reader', 'fullname' => null]);
        Operator::factory()->create(['username' => 'waiting']);
        Operator::factory()->inactive()->create(['username' => 'inactive']);
        $notification = monitoredNotification(attributes: ['created_by' => $actor->id]);
        readBy($notification, $reader);

        $response = $this->actingAs($actor)->getJson(route('notification.show', $notification))->assertOk();

        expect($response->json('notification'))->toMatchArray(['id' => $notification->id, 'audience' => 3, 'read_count' => 1, 'creator' => $actor->fullname ?: $actor->username])
            ->and(array_column($response->json('readers'), 'name'))->toBe(['reader'])
            ->and(array_column($response->json('pending'), 'username'))->toEqualCanonicalizing([$actor->username, 'waiting']);
    });

    it('limits a targeted notification to its recipient', function () {
        $recipient = Operator::factory()->create();
        $notification = monitoredNotification($recipient);

        $response = $this->actingAs(notificationActor(['notification.read']))->getJson(route('notification.show', $notification));

        expect($response->json('notification.audience'))->toBe(1)
            ->and(array_column($response->json('pending'), 'id'))->toBe([$recipient->id]);
    });
});

describe('create', function () {
    it('renders the compose form with operators, roles and types', function () {
        $actor = notificationActor(['notification.create']);

        $this->actingAs($actor)
            ->get(route('notification.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notification::Create')
                ->has('operators', 1)
                ->where('operators.0.value', $actor->id)
                ->has('roles', 1)
                ->where('types', ['info', 'alert']));
    });

    it('forbids an operator without notification.create', function () {
        $this->actingAs(notificationActor(['notification.read']))->get(route('notification.create'))->assertForbidden();
    });
});

describe('store', function () {
    it('broadcasts one global notification from the actor and audits it', function () {
        Event::fake([NotificationCreated::class]);
        $actor = notificationActor(['notification.create']);

        $this->actingAs($actor)
            ->post(route('notification.store'), composeForm())
            ->assertRedirect(route('notification.index'))
            ->assertSessionHas('success', __('messages.notifications.flash.sent'));

        $notification = Notification::query()->sole();
        expect($notification)->toMatchArray([
            'type' => 'alert',
            'title' => 'Maintenance tonight',
            'description' => 'The app is down from 22:00.',
            'icon' => 'tabler:tool',
            'link' => '/operator',
            'target' => Notification::TARGET_GLOBAL,
            'created_by' => $actor->id,
        ]);
        Event::assertDispatchedTimes(NotificationCreated::class, 1);
        expect(OperatorLog::query()->where('event', 'created')->where('subject_id', $notification->id)->sole()->operator_id)->toBe($actor->id);
    });

    it('sends one row per picked operator', function () {
        Event::fake([NotificationCreated::class]);
        [$first, $second] = Operator::factory()->count(2)->create();

        $this->actingAs(notificationActor(['notification.create']))
            ->post(route('notification.store'), composeForm(['target' => 'operators', 'operators' => [$first->id, $second->id], 'roles' => ['ignored']]))
            ->assertRedirect(route('notification.index'));

        expect(Notification::query()->orderBy('operator_id')->pluck('operator_id')->all())->toBe([$first->id, $second->id]);
        Event::assertDispatchedTimes(NotificationCreated::class, 2);
    });

    it('sends once to every holder of the picked roles', function () {
        Event::fake([NotificationCreated::class]);
        $editor = Operator::factory()->withRole('editors')->create();
        $writer = Operator::factory()->withRole('writers')->create();
        $both = Operator::factory()->withRole('editors')->create();
        $both->assignRole('writers');
        Operator::factory()->withRole('readers')->create();

        $this->actingAs(notificationActor(['notification.create']))
            ->post(route('notification.store'), composeForm(['target' => 'roles', 'roles' => ['editors', 'writers']]))
            ->assertRedirect(route('notification.index'));

        expect(Notification::query()->orderBy('operator_id')->pluck('operator_id')->all())->toBe([$editor->id, $writer->id, $both->id]);
        Event::assertDispatchedTimes(NotificationCreated::class, 3);
    });

    it('sends nothing and warns when nobody holds the roles', function () {
        Event::fake([NotificationCreated::class]);
        Operator::factory()->withRole('empty')->create()->removeRole('empty');

        $this->actingAs(notificationActor(['notification.create']))
            ->from(route('notification.create'))
            ->post(route('notification.store'), composeForm(['target' => 'roles', 'roles' => ['empty']]))
            ->assertRedirect(route('notification.create'))
            ->assertSessionHas('warning', __('messages.notifications.flash.noRecipients'));

        expect(Notification::query()->count())->toBe(0);
        Event::assertNotDispatched(NotificationCreated::class);
    });

    it('rejects unsafe links, unknown recipients and a missing audience list', function (array $overrides, string $field) {
        Event::fake([NotificationCreated::class]);

        $this->actingAs(notificationActor(['notification.create']))
            ->post(route('notification.store'), composeForm($overrides))
            ->assertSessionHasErrors($field);

        expect(Notification::query()->count())->toBe(0);
    })->with([
        'javascript link' => [['link' => 'javascript:alert(1)'], 'link'],
        'protocol-relative link' => [['link' => '//evil.test'], 'link'],
        'unknown type' => [['type' => 'shout'], 'type'],
        'operators without list' => [['target' => 'operators'], 'operators'],
        'unknown operator' => [['target' => 'operators', 'operators' => [999999]], 'operators.0'],
        'unknown role' => [['target' => 'roles', 'roles' => ['nobody']], 'roles.0'],
        'icon with markup' => [['icon' => '<svg>'], 'icon'],
    ]);

    it('forbids an operator without notification.create', function () {
        $this->actingAs(notificationActor(['notification.read']))->post(route('notification.store'), composeForm())->assertForbidden();

        expect(Notification::query()->count())->toBe(0);
    });
});

describe('destroy', function () {
    it('deletes the notification with its read receipts and audits it', function () {
        $actor = notificationActor(['notification.delete']);
        $notification = monitoredNotification();
        readBy($notification, $actor);

        $this->actingAs($actor)
            ->delete(route('notification.destroy', $notification))
            ->assertRedirect(route('notification.index'))
            ->assertSessionHas('success', __('messages.notifications.flash.deleted'));

        expect(Notification::query()->count())->toBe(0)
            ->and(NotificationRead::query()->count())->toBe(0)
            ->and(OperatorLog::query()->where('event', 'deleted')->where('subject_id', $notification->id)->sole()->before)->toMatchArray(['title' => 'Hello']);
    });

    it('forbids an operator without notification.delete', function () {
        $notification = monitoredNotification();

        $this->actingAs(notificationActor(['notification.read']))->delete(route('notification.destroy', $notification))->assertForbidden();

        expect(Notification::query()->count())->toBe(1);
    });
});
