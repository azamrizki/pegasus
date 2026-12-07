<?php

use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\Operator;

/**
 * A notification row, global unless an operator is given.
 */
function feedNotification(?Operator $recipient = null, string $title = 'Hello', ?string $createdAt = null): Notification
{
    $notification = Notification::query()->create([
        'type' => 'info',
        'title' => $title,
        'target' => $recipient ? Notification::TARGET_OPERATOR : Notification::TARGET_GLOBAL,
        'operator_id' => $recipient?->id,
    ]);

    if ($createdAt !== null) {
        $notification->forceFill(['created_at' => $createdAt])->save();
    }

    return $notification;
}

describe('index', function () {
    it('lists global notifications and those addressed to the operator, newest first, with read state and unread count', function () {
        $operator = Operator::factory()->create();
        $other = Operator::factory()->create();
        $global = feedNotification(title: 'Global', createdAt: '2026-01-01 10:00:00');
        $mine = feedNotification($operator, 'Mine', '2026-01-02 10:00:00');
        feedNotification($other, 'Theirs', '2026-01-03 10:00:00');
        NotificationRead::query()->create(['notification_id' => $global->id, 'operator_id' => $operator->id, 'read_at' => now()]);

        $this->actingAs($operator)
            ->getJson(route('api.notifications'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('items.0.id', $mine->id)
            ->assertJsonPath('items.0.read', false)
            ->assertJsonPath('items.1.id', $global->id)
            ->assertJsonPath('items.1.read', true)
            ->assertJsonCount(2, 'items');
    });

    it('holds at most fifteen notifications', function () {
        $operator = Operator::factory()->create();
        foreach (range(1, 17) as $index) {
            feedNotification(title: "N{$index}");
        }

        $this->actingAs($operator)->getJson(route('api.notifications'))->assertJsonCount(15, 'items')->assertJsonPath('unread', 17);
    });

    it('returns 401 to guests', function () {
        $this->getJson(route('api.notifications'))->assertUnauthorized();
    });
});

describe('feed', function () {
    it('pages the history and reports paging and unread figures', function () {
        $operator = Operator::factory()->create();
        foreach (range(1, 3) as $index) {
            feedNotification(title: "N{$index}", createdAt: "2026-01-0{$index} 10:00:00");
        }

        $this->actingAs($operator)
            ->getJson(route('api.notifications.feed', ['perPage' => 2, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('unread', 3)
            ->assertJsonPath('items.0.title', 'N1')
            ->assertJsonCount(1, 'items');
    });

    it('keeps only unread notifications when asked', function () {
        $operator = Operator::factory()->create();
        $read = feedNotification(title: 'Read');
        $unread = feedNotification(title: 'Unread');
        NotificationRead::query()->create(['notification_id' => $read->id, 'operator_id' => $operator->id, 'read_at' => now()]);

        $this->actingAs($operator)
            ->getJson(route('api.notifications.feed', ['filter' => 'unread']))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.id', $unread->id);
    });

    it('never shows notifications addressed to somebody else', function () {
        $operator = Operator::factory()->create();
        feedNotification(Operator::factory()->create());

        $this->actingAs($operator)->getJson(route('api.notifications.feed'))->assertJsonPath('total', 0)->assertJsonPath('unread', 0);
    });

    it('caps the page size at fifty', function () {
        $operator = Operator::factory()->create();
        foreach (range(1, 51) as $index) {
            feedNotification(title: "N{$index}");
        }

        $this->actingAs($operator)
            ->getJson(route('api.notifications.feed', ['perPage' => 500]))
            ->assertOk()
            ->assertJsonCount(50, 'items')
            ->assertJsonPath('last_page', 2);
    });

    it('returns 422 for an unknown filter', function () {
        $this->actingAs(Operator::factory()->create())
            ->getJson(route('api.notifications.feed', ['filter' => 'everything']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filter');
    });
});

describe('read', function () {
    it('marks one visible notification read once and returns the new unread count', function () {
        $operator = Operator::factory()->create();
        $notification = feedNotification($operator);
        feedNotification();

        $this->actingAs($operator)->postJson(route('api.notifications.read', $notification))->assertOk()->assertJsonPath('unread', 1);
        $this->actingAs($operator)->postJson(route('api.notifications.read', $notification))->assertOk()->assertJsonPath('unread', 1);

        expect(NotificationRead::query()->where('notification_id', $notification->id)->pluck('operator_id')->all())->toBe([$operator->id]);
    });

    it('returns 404 for a notification addressed to somebody else and writes nothing', function () {
        $operator = Operator::factory()->create();
        $notification = feedNotification(Operator::factory()->create());

        $this->actingAs($operator)->postJson(route('api.notifications.read', $notification))->assertNotFound();

        expect(NotificationRead::query()->count())->toBe(0);
    });

    it('returns 401 to guests', function () {
        $this->postJson(route('api.notifications.read', feedNotification()))->assertUnauthorized();
    });
});

describe('readAll', function () {
    it('marks everything the operator may see as read, and nothing else', function () {
        $operator = Operator::factory()->create();
        $other = Operator::factory()->create();
        $alreadyRead = feedNotification();
        feedNotification();
        feedNotification($operator);
        $theirs = feedNotification($other);
        NotificationRead::query()->create(['notification_id' => $alreadyRead->id, 'operator_id' => $operator->id, 'read_at' => now()]);

        $this->actingAs($operator)
            ->postJson(route('api.notifications.read-all'))
            ->assertOk()
            ->assertJson(['success' => true, 'marked' => 2, 'unread' => 0]);

        expect(NotificationRead::query()->where('operator_id', $operator->id)->count())->toBe(3)
            ->and(NotificationRead::query()->where('notification_id', $theirs->id)->exists())->toBeFalse();
        $this->actingAs($operator)->getJson(route('api.notifications'))->assertJsonPath('unread', 0);
    });
});
