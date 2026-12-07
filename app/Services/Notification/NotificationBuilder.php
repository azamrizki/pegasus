<?php

namespace App\Services\Notification;

use App\Actions\Notification\CreateNotification;
use App\Actions\Notification\OperatorIdsWithRole;
use App\Events\NotificationCreated;
use App\Models\Notification;
use App\Models\Operator;
use App\Services\NotificationService;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Fluent builder behind `NotificationService::info()` / `::alert()`.
 *
 * Nothing is written until a terminal (`toAll()`, `to()`, `toRole()`) is
 * called; each terminal persists the row(s) through the notification actions
 * and pushes them over Reverb so open sessions update their bell without
 * polling. Created by {@see NotificationService}, never by hand.
 */
final class NotificationBuilder
{
    private ?string $description = null;

    private ?string $icon = null;

    private ?string $link = null;

    /** @var array<string, mixed>|null */
    private ?array $data = null;

    /** Broadcasting can be switched off for bulk/seed writes. */
    private bool $broadcast = true;

    public function __construct(
        private readonly CreateNotification $createNotification,
        private readonly OperatorIdsWithRole $operatorIdsWithRole,
        private readonly Dispatcher $dispatcher,
        private readonly LoggerInterface $loggerInterface,
        private string $type,
        private string $title,
        private ?int $createdBy,
    ) {}

    /**
     * Semantic kind: `alert` or `info` (any string is accepted; the two
     * shipped types have icons and colours defined on the client).
     */
    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * The headline shown in the bell.
     */
    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    /**
     * Optional body text under the title.
     */
    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Tabler icon name, e.g. `tabler:database-off`. Omit to use the type default.
     */
    public function icon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * Where clicking the notification navigates: internal path or absolute URL.
     */
    public function link(?string $link): self
    {
        $this->link = $link;

        return $this;
    }

    /**
     * Extra machine-readable payload carried alongside the message.
     *
     * @param  array<string, mixed>|null  $data
     */
    public function data(?array $data): self
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Attribute the notification to an operator. Defaults to the authenticated
     * one; pass null explicitly for a system-emitted notification.
     */
    public function from(Operator|int|null $operator): self
    {
        $this->createdBy = $operator instanceof Operator ? $operator->id : $operator;

        return $this;
    }

    /**
     * Persist without broadcasting, for seeders, imports and other bulk writes
     * that would otherwise flood the socket.
     */
    public function silent(): self
    {
        $this->broadcast = false;

        return $this;
    }

    /**
     * Terminal: one row visible to every operator.
     */
    public function toAll(): Notification
    {
        return $this->persist(Notification::TARGET_GLOBAL, null);
    }

    /**
     * Terminal: one row per distinct recipient.
     *
     * @param  Operator|int|iterable<Operator|int>  $operators
     * @return Collection<int, Notification>
     */
    public function to(Operator|int|iterable $operators): Collection
    {
        $ids = [];

        foreach (is_iterable($operators) ? $operators : [$operators] as $operator) {
            $ids[] = $operator instanceof Operator ? $operator->id : $operator;
        }

        return (new Collection(array_values(array_unique($ids))))
            ->map(fn (int $id): Notification => $this->persist(Notification::TARGET_OPERATOR, $id));
    }

    /**
     * Terminal: one row per operator holding the given role.
     *
     * @return Collection<int, Notification>
     */
    public function toRole(string $role): Collection
    {
        $operatorIds = $this->operatorIdsWithRole
            ->handle($role);

        return $this->to($operatorIds);
    }

    /**
     * Write one notification row and broadcast it unless silenced.
     *
     * The row is the source of truth and the push a convenience: a websocket
     * server that is down or unreachable must not fail the business operation
     * that emitted the notification, so a failed broadcast is only logged. The
     * client picks the row up on its next fetch either way.
     */
    private function persist(string $target, ?int $operatorId): Notification
    {
        $notification = $this->createNotification
            ->handle([
                'type' => $this->type,
                'icon' => $this->icon,
                'title' => $this->title,
                'description' => $this->description,
                'link' => $this->link,
                'target' => $target,
                'operator_id' => $operatorId,
                'data' => $this->data,
                'created_by' => $this->createdBy,
            ]);

        if ($this->broadcast) {
            try {
                $this->dispatcher
                    ->dispatch(new NotificationCreated($notification));
            } catch (Throwable $exception) {
                $this->loggerInterface
                    ->warning('Notification broadcast failed', ['id' => $notification->id, 'error' => $exception->getMessage()]);
            }
        }

        return $notification;
    }
}
