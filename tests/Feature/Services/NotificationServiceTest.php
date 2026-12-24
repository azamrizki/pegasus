<?php

use App\Events\NotificationCreated;
use App\Models\Notification;
use App\Models\Operator;
use App\Services\DisplayTimezoneService;
use App\Services\NotificationService;
use App\Services\PreferenceService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;

it('creates one global row for every operator and broadcasts it on the shared channel', function () {
    Event::fake([NotificationCreated::class]);
    $sender = Operator::factory()->create();
    $this->actingAs($sender);

    $notification = app(NotificationService::class)->info('Import finished')
        ->description('1,204 rows imported.')
        ->icon('tabler:file-import')
        ->link('/operator')
        ->data(['rows' => 1204])
        ->toAll();

    expect(Notification::query()->sole())
        ->id->toBe($notification->id)
        ->type->toBe('info')
        ->title->toBe('Import finished')
        ->description->toBe('1,204 rows imported.')
        ->icon->toBe('tabler:file-import')
        ->link->toBe('/operator')
        ->data->toBe(['rows' => 1204])
        ->target->toBe(Notification::TARGET_GLOBAL)
        ->operator_id->toBeNull()
        ->created_by->toBe($sender->id);

    Event::assertDispatchedTimes(NotificationCreated::class, 1);
    Event::assertDispatched(fn (NotificationCreated $event): bool => $event->notification->is($notification)
        && $event->broadcastOn() == new PrivateChannel('notifications')
        && $event->broadcastWith() === [...$notification->toPayload(), 'created_at' => $notification->created_at?->toIso8601String()]);
});

it('broadcasts the creation time with its offset, whatever display timezone the sender has', function () {
    Event::fake([NotificationCreated::class]);
    $this->freezeTime();
    config(['app.timezone' => 'Asia/Jakarta']);
    $sender = Operator::factory()->create();
    app(PreferenceService::class)->set($sender, 'timezone', 'Asia/Tokyo');
    app(DisplayTimezoneService::class)->forget();
    $this->actingAs($sender);

    app(NotificationService::class)->info('Backup done')->toAll();

    Event::assertDispatched(fn (NotificationCreated $event): bool => $event->broadcastWith()['created_at'] === $event->notification->created_at?->setTimezone('Asia/Jakarta')->toIso8601String()
        && str_ends_with((string) $event->broadcastWith()['created_at'], '+07:00'));
});

it('creates one row per distinct recipient on their own channel', function () {
    Event::fake([NotificationCreated::class]);
    [$first, $second] = Operator::factory()->count(2)->create();

    $notifications = app(NotificationService::class)->alert('Payment failed')->to([$first, $second->id, $first]);

    expect($notifications)->toHaveCount(2)
        ->and(Notification::query()->orderBy('id')->get(['type', 'target', 'operator_id'])->toArray())->toBe([
            ['type' => 'alert', 'target' => Notification::TARGET_OPERATOR, 'operator_id' => $first->id],
            ['type' => 'alert', 'target' => Notification::TARGET_OPERATOR, 'operator_id' => $second->id],
        ]);

    Event::assertDispatchedTimes(NotificationCreated::class, 2);
    Event::assertDispatched(fn (NotificationCreated $event): bool => $event->broadcastOn() == new PrivateChannel("notifications.operator.{$second->id}"));
});

it('targets every holder of a role and nobody else', function () {
    Event::fake([NotificationCreated::class]);
    $admins = Operator::factory()->count(2)->withRole('superadmin')->create();
    Operator::factory()->withRole('staff')->create();
    Operator::factory()->create();

    app(NotificationService::class)->alert('Nightly backup failed')->toRole('superadmin');

    expect(Notification::query()->orderBy('operator_id')->pluck('operator_id')->all())->toBe($admins->pluck('id')->all());
    Event::assertDispatchedTimes(NotificationCreated::class, 2);
});

it('leaves the sender empty without a signed-in operator or when sent as the system', function () {
    Event::fake([NotificationCreated::class]);
    $operator = Operator::factory()->create();

    $anonymous = app(NotificationService::class)->info('Queued job finished')->toAll();

    $this->actingAs($operator);
    $system = app(NotificationService::class)->info('Disk almost full')->from(null)->toAll();

    expect($anonymous->created_by)->toBeNull()
        ->and($system->created_by)->toBeNull();
});

it('persists a silent notification without broadcasting it', function () {
    Event::fake([NotificationCreated::class]);

    app(NotificationService::class)->info('Seeded')->silent()->toAll();

    expect(Notification::query()->count())->toBe(1);
    Event::assertNotDispatched(NotificationCreated::class);
});

it('keeps the notification when broadcasting fails', function () {
    Event::listen(NotificationCreated::class, function (): void {
        throw new RuntimeException('Reverb is down');
    });

    $notification = app(NotificationService::class)->info('Still stored')->toAll();

    expect(Notification::query()->sole()->is($notification))->toBeTrue();
});

it('sends from an attribute array to everyone or to one operator', function () {
    Event::fake([NotificationCreated::class]);
    $operator = Operator::factory()->create();
    $service = app(NotificationService::class);

    $global = $service->send(['title' => 'Maintenance tonight']);
    $targeted = $service->send(['type' => 'alert', 'title' => 'Password expires', 'target' => Notification::TARGET_OPERATOR, 'operator_id' => $operator->id]);

    expect($global)->type->toBe('info')->target->toBe(Notification::TARGET_GLOBAL)
        ->and($targeted)->type->toBe('alert')->target->toBe(Notification::TARGET_OPERATOR)->operator_id->toBe($operator->id);

    expect(fn () => $service->send(['title' => 'Nobody', 'target' => Notification::TARGET_OPERATOR]))
        ->toThrow(InvalidArgumentException::class);
});
