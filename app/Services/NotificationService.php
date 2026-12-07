<?php

namespace App\Services;

use App\Actions\Notification\CreateNotification;
use App\Actions\Notification\OperatorIdsWithRole;
use App\Models\Notification;
use App\Models\Operator;
use App\Services\Notification\NotificationBuilder;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Events\Dispatcher;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

/**
 * Entry point of the notification library.
 *
 * Any process (controller, job, command, observer, listener) emits a durable
 * notification through here. A notification is NOT a toast: toasts report the
 * immediate outcome of the action the operator just took and vanish; a
 * notification is persisted, carries read/unread state per operator, shows up
 * in the bell menu and is auditable from the Notifications monitoring page.
 *
 * Usage:
 *     $this->notificationService
 *         ->info('Import finished')
 *         ->description('1,204 rows imported.')
 *         ->link('/operator')
 *         ->toAll();
 *
 *     $this->notificationService
 *         ->alert('Payment failed')
 *         ->to($operator);
 *
 *     $this->notificationService
 *         ->alert('Nightly backup failed')
 *         ->icon('tabler:database-off')
 *         ->toRole('superadmin');
 */
final readonly class NotificationService
{
    public function __construct(
        private CreateNotification $createNotification,
        private OperatorIdsWithRole $operatorIdsWithRole,
        private AuthFactory $authFactory,
        private Dispatcher $dispatcher,
        private LoggerInterface $loggerInterface,
    ) {}

    /**
     * Start a builder for an arbitrary type, attributed to the authenticated
     * operator (none when nobody is signed in).
     */
    public function make(string $type, string $title): NotificationBuilder
    {
        $operator = $this->authFactory
            ->guard()
            ->user();

        return new NotificationBuilder(
            $this->createNotification,
            $this->operatorIdsWithRole,
            $this->dispatcher,
            $this->loggerInterface,
            $type,
            $title,
            $operator instanceof Operator ? $operator->id : null,
        );
    }

    /**
     * Informational notification: something happened worth knowing about.
     */
    public function info(string $title): NotificationBuilder
    {
        return $this->make('info', $title);
    }

    /**
     * Alert notification: something needs attention or went wrong.
     */
    public function alert(string $title): NotificationBuilder
    {
        return $this->make('alert', $title);
    }

    /**
     * Emit straight from an attribute array, skipping the fluent builder.
     *
     * @param  array{type?: string, title: string, description?: string|null, icon?: string|null, link?: string|null, target?: string, operator_id?: int|null, data?: array<string, mixed>|null}  $attributes
     *
     * @throws InvalidArgumentException When an operator target carries no operator id.
     */
    public function send(array $attributes): Notification
    {
        $builder = $this->make($attributes['type'] ?? 'info', $attributes['title'])
            ->description($attributes['description'] ?? null)
            ->icon($attributes['icon'] ?? null)
            ->link($attributes['link'] ?? null)
            ->data($attributes['data'] ?? null);

        if (($attributes['target'] ?? Notification::TARGET_GLOBAL) !== Notification::TARGET_OPERATOR) {
            return $builder->toAll();
        }

        $operatorId = $attributes['operator_id'] ?? null;

        if ($operatorId === null) {
            throw new InvalidArgumentException('An operator notification needs an operator_id.');
        }

        return $builder->to($operatorId)->firstOrFail();
    }
}
