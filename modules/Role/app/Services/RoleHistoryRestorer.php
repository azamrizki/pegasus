<?php

namespace Modules\Role\Services;

use App\Contracts\HistoryRestorer;
use App\Models\Operator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Arr;
use Modules\Role\Http\Requests\SaveRoleRequest;

/**
 * Puts a role's name and 2FA requirement back from its history (`log-history.restore`): validated with the role
 * form's rules (the name stays unique), saved through {@see RoleService::restoreAttributes()} with the role's
 * present permissions, so the superadmin role stays untouchable and containment applies. Permissions are never
 * restored.
 */
final readonly class RoleHistoryRestorer implements HistoryRestorer
{
    /** The attributes a restore may set back. */
    public const FIELDS = ['name', 'requires_2fa'];

    public function __construct(
        private RoleService $roleService,
        private ValidationFactory $validationFactory,
        private Translator $translator,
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
        return $this->roleService
            ->historyValues($actor, $id, self::FIELDS);
    }

    /**
     * {@inheritDoc}
     */
    public function restore(Operator $actor, int $id, array $values): void
    {
        $rules = Arr::only(SaveRoleRequest::attributeRules($id), array_keys($values));
        $name = $this->translator
            ->get('messages.role.fields.name');
        $validated = $this->validationFactory
            ->make($values, $rules, [], ['name' => is_string($name) ? $name : 'name'])
            ->validate();
        $data = [];

        if (array_key_exists('name', $validated)) {
            $data['name'] = (string) $validated['name'];
        }

        if (array_key_exists('requires_2fa', $validated)) {
            $data['requires_2fa'] = (bool) $validated['requires_2fa'];
        }

        $this->roleService
            ->restoreAttributes($actor, $id, $data);
    }
}
