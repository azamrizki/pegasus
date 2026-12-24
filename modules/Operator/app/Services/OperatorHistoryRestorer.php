<?php

namespace Modules\Operator\Services;

use App\Contracts\HistoryRestorer;
use App\Models\Operator;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Arr;
use Modules\Operator\Http\Requests\UpdateOperatorRequest;

/**
 * Puts an operator's attributes back from its history (`log-history.restore`): validated with the edit form's
 * rules (the email stays unique), saved through {@see OperatorService::restoreAttributes()} with the checks of
 * the edit form (containment, protected operators, never deactivating or blocking oneself). The username, the
 * password, the roles and the permissions are never restored.
 */
final readonly class OperatorHistoryRestorer implements HistoryRestorer
{
    /** The attributes a restore may set back. */
    public const FIELDS = ['fullname', 'email', 'phone', 'active', 'blocked', 'blocked_reason'];

    public function __construct(
        private OperatorService $operatorService,
        private ValidationFactory $validationFactory,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function fields(): array
    {
        return self::FIELDS;
    }

    /**
     * {@inheritDoc}
     */
    public function current(Operator $actor, int $id): ?array
    {
        return $this->operatorService
            ->historyValues($actor, $id, self::FIELDS);
    }

    /**
     * {@inheritDoc}
     */
    public function restore(Operator $actor, int $id, array $values): void
    {
        $rules = Arr::only(UpdateOperatorRequest::attributeRules($id), array_keys($values));
        $validated = $this->validationFactory
            ->make($values, $rules)
            ->validate();

        $this->operatorService
            ->restoreAttributes($actor, $id, $validated);
    }
}
