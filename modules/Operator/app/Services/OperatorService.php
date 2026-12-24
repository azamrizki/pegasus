<?php

namespace Modules\Operator\Services;

use App\Models\Operator;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogService;
use App\Services\ImpersonationService;
use App\Services\RbacService;
use App\Services\TableExportService;
use App\Services\TableSummaryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Operator\Actions\CreateOperator;
use Modules\Operator\Actions\DeleteOperator;
use Modules\Operator\Actions\FindOperator;
use Modules\Operator\Actions\FindOperatorsForBulk;
use Modules\Operator\Actions\OperatorAccess;
use Modules\Operator\Actions\OperatorTableQuery;
use Modules\Operator\Actions\PaginateOperators;
use Modules\Operator\Actions\RestoreOperator;
use Modules\Operator\Actions\SetOperatorActive;
use Modules\Operator\Actions\UpdateOperator;
use Modules\Operator\Actions\UpdateOperatorAttributes;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Operator accounts: the table and its export, create, edit, archive, restore and bulk actions.
 *
 * Every write is contained by {@see RbacService}: an actor only manages operators whose roles it
 * could assign and whose direct permissions it holds itself, and only hands out roles and
 * permissions within that same scope. The FormRequests validate against the same lists, so the
 * checks here are the backstop for every other caller. Attribute changes are audited by the
 * model's LogsActivity trait; role and permission changes are audited here.
 *
 * @phpstan-type TableFilters array{search?: string|null, archive?: bool|null, active?: bool|null, sortColumn?: string|null, sortDir?: string|null}
 * @phpstan-type CreateData array{username: string, password: string, role: string|null, permissions: list<string>, fullname: string|null, email: string|null, phone: string|null, active: bool}
 *
 * @phpstan-import-type Summary from TableSummaryService
 *
 * @phpstan-type UpdateData array{role: string, permissions: list<string>, password: string|null, fullname: string|null, email: string|null, phone: string|null, active: bool, blocked: bool, blocked_reason: string|null}
 * @phpstan-type AttributeData array{fullname: string|null, email: string|null, phone: string|null, active: bool, blocked: bool, blocked_reason: string|null}
 */
final readonly class OperatorService
{
    /** Bulk action that switches the selected operators on or off. */
    public const BULK_UPDATE = 'update';

    /** Bulk action that archives live operators and purges archived ones. */
    public const BULK_DELETE = 'delete';

    public function __construct(
        private OperatorTableQuery $operatorTableQuery,
        private PaginateOperators $paginateOperators,
        private FindOperator $findOperator,
        private FindOperatorsForBulk $findOperatorsForBulk,
        private OperatorAccess $operatorAccess,
        private CreateOperator $createOperator,
        private UpdateOperator $updateOperator,
        private UpdateOperatorAttributes $updateOperatorAttributes,
        private SetOperatorActive $setOperatorActive,
        private DeleteOperator $deleteOperator,
        private RestoreOperator $restoreOperator,
        private RbacService $rbacService,
        private TableExportService $tableExportService,
        private TableSummaryService $tableSummaryService,
        private ActivityLogService $activityLogService,
        private ImpersonationService $impersonationService,
        private Translator $translator,
        private ConnectionInterface $connectionInterface,
    ) {}

    /**
     * One page of the operator table, roles included. Each row also says whether the actor may sign in
     * as that operator (`impersonable`, {@see ImpersonationService::canImpersonate()}).
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function table(Operator $actor, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->operatorTableQuery
            ->handle($filters);
        $page = $this->paginateOperators
            ->handle($query, $perPage);

        return $page->through(fn (Operator $operator): array => $this->tableRow($actor, $operator));
    }

    /**
     * The summary of the same table view: the row count without search and filters (null when none
     * is active) and no column totals.
     *
     * @param  TableFilters  $filters
     * @return Summary
     */
    public function tableSummary(array $filters): array
    {
        return $this->tableSummaryService
            ->summary(fn (array $queryFilters): Builder => $this->operatorTableQuery
                ->handle($queryFilters), $filters);
    }

    /**
     * Every row the table matches, as CSV or XLSX. The columns mirror the table and are listed by
     * hand, so credentials never leave.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        $query = $this->operatorTableQuery
            ->handle($filters);

        return $this->tableExportService
            ->download('operator', $query, [
                'messages.operator.columns.username' => fn (Operator $operator): string => $operator->username,
                'messages.operator.columns.fullname' => fn (Operator $operator): ?string => $operator->fullname,
                'messages.operator.columns.role' => fn (Operator $operator): string => $operator->roles->pluck('name')->implode(', '),
                'messages.operator.columns.email' => fn (Operator $operator): ?string => $operator->email,
                'messages.operator.columns.status' => fn (Operator $operator): string => $this->statusText($operator),
                'messages.operator.columns.created' => fn (Operator $operator): mixed => $operator->created_at,
            ], $format);
    }

    /**
     * What the create and edit forms offer the actor: the roles it may assign, the permissions it
     * may grant, and the menu rows that group the permission matrix by module.
     *
     * @return array{roles: list<array{id: int, name: string}>, permissions: list<array{value: string}>, modules: list<array{label: string, slug: string|null, depth: int}>}
     */
    public function formOptions(Operator $actor): array
    {
        $assignableRoles = $this->rbacService
            ->assignableRoles($actor);
        $grantablePermissions = $this->rbacService
            ->grantablePermissions($actor);
        $menuRows = $this->rbacService
            ->menuRows();

        return [
            'roles' => array_values($assignableRoles->map(fn (Role $role): array => [
                'id' => (int) $role->getKey(),
                'name' => (string) $role->name,
            ])->all()),
            'permissions' => array_values($grantablePermissions->map(fn (Permission $permission): array => [
                'value' => (string) $permission->name,
            ])->all()),
            'modules' => $menuRows,
        ];
    }

    /**
     * The edit form's values for an operator the actor may edit.
     *
     * @return array{id: int, username: string, fullname: string|null, email: string|null, phone: string|null, active: bool, blocked: bool, blocked_reason: string|null, login_attempt: int, role: string|null, permissions: list<string>}
     *
     * @throws AuthorizationException
     */
    public function editable(Operator $actor, Operator $operator): array
    {
        $this->ensureEditable($operator);
        $this->ensureCanManage($actor, $operator);

        $access = $this->operatorAccess
            ->handle($operator);

        return [
            'id' => $operator->id,
            'username' => $operator->username,
            'fullname' => $operator->fullname,
            'email' => $operator->email,
            'phone' => $operator->phone,
            'active' => $operator->active,
            'blocked' => $operator->blocked,
            'blocked_reason' => $operator->blocked_reason,
            'login_attempt' => $operator->login_attempt,
            'role' => $access['roles'][0] ?? null,
            'permissions' => $access['permissions'],
        ];
    }

    /**
     * Create an operator from the form, giving only a role and permissions the actor may hand out.
     *
     * @param  CreateData  $data
     *
     * @throws AuthorizationException
     */
    public function create(Operator $actor, array $data): Operator
    {
        $roles = $data['role'] === null ? [] : [$data['role']];

        $this->ensureCanGrant($actor, $roles, $data['permissions']);

        return $this->insert($data, $roles);
    }

    /**
     * Create an operator from the console. The shell is trusted: there is no actor, so no grant
     * containment applies and any existing role may be given.
     *
     * @param  CreateData  $data
     */
    public function createFromConsole(array $data): Operator
    {
        return $this->insert($data, $data['role'] === null ? [] : [$data['role']]);
    }

    /**
     * Save the edit form. A new password replaces the old one only when given. Unblocking clears
     * the reason and resets the failed sign-in counter. The actor cannot deactivate or block its
     * own account, which would end its session on the next request.
     *
     * @param  UpdateData  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function update(Operator $actor, Operator $operator, array $data): Operator
    {
        $this->ensureEditable($operator);
        $this->ensureCanManage($actor, $operator);
        $this->ensureCanGrant($actor, [$data['role']], $data['permissions']);

        $attributes = $this->attributes($actor, $operator, $data);

        if ($data['password'] !== null && $data['password'] !== '') {
            $attributes['password'] = $data['password'];
        }

        return $this->connectionInterface
            ->transaction(function () use ($operator, $attributes, $data): Operator {
                $before = $this->operatorAccess
                    ->handle($operator);
                $after = ['roles' => [$data['role']], 'permissions' => $this->sorted($data['permissions'])];

                $this->updateOperator
                    ->handle($operator, $attributes, $after['roles'], $after['permissions']);

                if ($before !== $after) {
                    $this->activityLogService
                        ->log('updated', $operator, $before, $after, ['access' => true]);
                }

                return $operator;
            });
    }

    /**
     * The present values of the given attributes of a live operator the actor may edit, for a restore from its
     * history; null when it is missing, archived, not editable or outside the actor's scope.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>|null
     */
    public function historyValues(Operator $actor, int $id, array $fields): ?array
    {
        try {
            $operator = $this->liveOperator($id);
        } catch (ModelNotFoundException) {
            return null;
        }

        if (! $operator->can_update || ! $this->canManage($actor, $operator)) {
            return null;
        }

        return Arr::only($operator->attributesToArray(), $fields);
    }

    /**
     * Put attributes back from the operator's history: the given values over the present ones, saved with the
     * checks of {@see self::update()} (editable, containment, never deactivating or blocking oneself, unblocking
     * resets the failed sign-ins). Roles and direct permissions stay as they are.
     *
     * @param  array<string, mixed>  $values  Already validated with the edit form's rules.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     * @throws ModelNotFoundException<Operator>
     */
    public function restoreAttributes(Operator $actor, int $id, array $values): void
    {
        $operator = $this->liveOperator($id);

        $this->ensureEditable($operator);
        $this->ensureCanManage($actor, $operator);

        $text = fn (string $field): ?string => array_key_exists($field, $values)
            ? (is_scalar($values[$field]) && (string) $values[$field] !== '' ? (string) $values[$field] : null)
            : $operator->getAttribute($field);
        $flag = fn (string $field): bool => array_key_exists($field, $values) ? (bool) $values[$field] : (bool) $operator->getAttribute($field);
        $attributes = $this->attributes($actor, $operator, [
            'fullname' => $text('fullname'),
            'email' => $text('email'),
            'phone' => $text('phone'),
            'active' => $flag('active'),
            'blocked' => $flag('blocked'),
            'blocked_reason' => $text('blocked_reason'),
        ]);

        $this->connectionInterface
            ->transaction(fn (): Operator => $this->updateOperatorAttributes
                ->handle($operator, $attributes));
    }

    /**
     * Archive a live operator or purge an archived one. Nobody deletes their own account.
     *
     * @return bool True when the operator was deleted permanently.
     *
     * @throws AuthorizationException
     */
    public function destroy(Operator $actor, int $id): bool
    {
        $operator = $this->findOperator
            ->handle($id);

        if ($actor->is($operator)) {
            throw new AuthorizationException('You cannot delete your own account.');
        }

        if (! $operator->can_delete) {
            throw new AuthorizationException('This operator cannot be deleted.');
        }

        $this->ensureCanManage($actor, $operator);

        return $this->deleteOperator
            ->handle($operator);
    }

    /**
     * Bring an archived operator back.
     *
     * @throws AuthorizationException
     */
    public function restore(Operator $actor, int $id): void
    {
        $operator = $this->findOperator
            ->handle($id, archivedOnly: true);

        $this->ensureCanManage($actor, $operator);

        $this->restoreOperator
            ->handle($operator);
    }

    /**
     * Apply a bulk action to the selected operators. The actor's own account, operators it may not
     * manage, and rows whose `can_update` / `can_delete` flag forbids the action are skipped.
     *
     * @param  list<int>  $ids
     * @param  self::BULK_*  $type
     * @return int How many operators the action was applied to.
     */
    public function bulk(Operator $actor, array $ids, string $type, bool $active = false): int
    {
        return $this->connectionInterface
            ->transaction(function () use ($actor, $ids, $type, $active): int {
                $applied = 0;
                $operators = $this->findOperatorsForBulk
                    ->handle($ids, $actor->id);

                foreach ($operators as $operator) {
                    if (! $this->canManage($actor, $operator)) {
                        continue;
                    }

                    if ($type === self::BULK_UPDATE && $operator->can_update) {
                        $this->setOperatorActive
                            ->handle($operator, $active);
                        $applied++;
                    }

                    if ($type === self::BULK_DELETE && $operator->can_delete) {
                        $this->deleteOperator
                            ->handle($operator);
                        $applied++;
                    }
                }

                return $applied;
            });
    }

    /**
     * One row of the operator table JSON: the operator (roles loaded, credentials hidden) and whether
     * the actor may sign in as it.
     *
     * @return array<string, mixed>
     */
    private function tableRow(Operator $actor, Operator $operator): array
    {
        $impersonable = $this->impersonationService
            ->canImpersonate($actor, $operator);

        return [...$operator->toArray(), 'impersonable' => $impersonable];
    }

    /**
     * Whether the actor may edit, delete or restore the operator: it could assign every role and
     * grant every direct permission the operator holds ({@see RbacService::canManageOperator()}).
     */
    private function canManage(Operator $actor, Operator $operator): bool
    {
        return $this->rbacService
            ->canManageOperator($actor, $operator);
    }

    /**
     * The attributes an edit saves: the reason only while blocked, the failed sign-in counter reset when
     * unblocking. The actor cannot deactivate or block its own account.
     *
     * @param  AttributeData|UpdateData  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function attributes(Operator $actor, Operator $operator, array $data): array
    {
        if ($actor->is($operator) && (! $data['active'] || $data['blocked'])) {
            throw ValidationException::withMessages([
                $data['blocked'] ? 'blocked' : 'active' => $this->translate('messages.operator.errors.self'),
            ]);
        }

        $attributes = [
            'fullname' => $data['fullname'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'active' => $data['active'],
            'blocked' => $data['blocked'],
            'blocked_reason' => $data['blocked'] ? $data['blocked_reason'] : null,
        ];

        if (! $data['blocked'] && $operator->blocked) {
            $attributes['login_attempt'] = 0;
        }

        return $attributes;
    }

    /**
     * A live (not archived) operator.
     *
     * @throws ModelNotFoundException<Operator>
     */
    private function liveOperator(int $id): Operator
    {
        $operator = $this->findOperator
            ->handle($id);

        if ($operator->trashed()) {
            throw (new ModelNotFoundException)->setModel(Operator::class, [$id]);
        }

        return $operator;
    }

    /**
     * Insert the operator with a lowercase username (sign-in matches it lowercased).
     *
     * @param  CreateData  $data
     * @param  list<string>  $roles
     */
    private function insert(array $data, array $roles): Operator
    {
        return $this->connectionInterface
            ->transaction(fn (): Operator => $this->createOperator
                ->handle([
                    'username' => Str::lower($data['username']),
                    'password' => $data['password'],
                    'fullname' => $data['fullname'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'active' => $data['active'],
                ], $roles, $this->sorted($data['permissions'])));
    }

    /**
     * Refuse an operator flagged as not editable.
     *
     * @throws AuthorizationException
     */
    private function ensureEditable(Operator $operator): void
    {
        if (! $operator->can_update) {
            throw new AuthorizationException('This operator cannot be edited.');
        }
    }

    /**
     * Refuse an operator the actor may not manage.
     *
     * @throws AuthorizationException
     */
    private function ensureCanManage(Operator $actor, Operator $operator): void
    {
        $this->rbacService
            ->ensureCanManageOperator($actor, $operator);
    }

    /**
     * Refuse roles the actor may not assign or permissions it may not grant.
     *
     * @param  list<string>  $roles
     * @param  list<string>  $permissions
     *
     * @throws AuthorizationException
     */
    private function ensureCanGrant(Operator $actor, array $roles, array $permissions): void
    {
        $assignable = $this->rbacService
            ->assignableRoles($actor)
            ->map(fn (Role $role): string => (string) $role->name)
            ->all();
        $grantable = $this->rbacService
            ->grantablePermissionNames($actor)
            ->all();

        if (array_diff($roles, $assignable) !== [] || array_diff($permissions, $grantable) !== []) {
            throw new AuthorizationException('You cannot grant a role or permission you do not hold.');
        }
    }

    /**
     * The status text the table shows: archived, blocked, inactive or active.
     */
    private function statusText(Operator $operator): string
    {
        return $this->translate(match (true) {
            $operator->deleted_at !== null => 'messages.common.archived',
            $operator->blocked => 'messages.common.blocked',
            ! $operator->active => 'messages.common.inactive',
            default => 'messages.common.active',
        });
    }

    /**
     * Unique names, sorted, so before/after snapshots compare equal when nothing changed.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private function sorted(array $names): array
    {
        $names = array_values(array_unique($names));
        sort($names);

        return $names;
    }

    /**
     * Translate a key for the active locale.
     */
    private function translate(string $key): string
    {
        $line = $this->translator
            ->get($key);

        return is_string($line) ? $line : $key;
    }
}
