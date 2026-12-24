<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;
use App\Services\DisplayTimezoneService;
use App\Services\PinService;
use App\Services\PreferenceService;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->freezeTime();
});

/**
 * A superadmin signed in, without a PIN.
 */
function impersonationSuperadmin(): Operator
{
    return Operator::factory()->superadmin()->create(['username' => 'boss', 'fullname' => 'Big Boss']);
}

/**
 * An ordinary operator who may read the operator page.
 *
 * @param  array<string, mixed>  $attributes
 */
function impersonationTarget(array $attributes = []): Operator
{
    return Operator::factory()->withPermissions(['operator.read'])->create(['username' => 'target', 'fullname' => 'Tina Target', ...$attributes]);
}

/**
 * Start signing in as the target, as the actor.
 */
function startImpersonating(Operator $actor, Operator $target): TestResponse
{
    return test()->actingAs($actor)->post(route('operator.impersonate', $target->id));
}

it('signs a superadmin in as the operator and shares the impersonator', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target)->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($target);

    $this->get(route('operator.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.id', $target->id)
            ->where('auth.impersonator.username', 'boss')
            ->where('auth.impersonator.name', 'Big Boss')
            ->where('auth.impersonator.since', now()->format('H:i'))
            ->where('auth.impersonator.started_at', now()->toIso8601String()));
});

it('shares the start time in the display timezone of the operator being impersonated', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();
    app(PreferenceService::class)->set($target, 'timezone', 'Asia/Tokyo');

    startImpersonating($actor, $target);
    app(DisplayTimezoneService::class)->forget();

    $this->get(route('operator.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('timezone', 'Asia/Tokyo')
            ->where('auth.impersonator.since', now()->setTimezone('Asia/Tokyo')->format('H:i'))
            ->where('auth.impersonator.started_at', now()->toIso8601String()));
});

it('writes the impersonated row under the superadmin and no login row', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target);

    $row = OperatorLog::query()->where('event', 'impersonated')->sole();

    expect($row->operator_id)->toBe($actor->id)
        ->and($row->subject_id)->toBe($target->id)
        ->and($row->context?->toArray())->toBe(['minutes' => 60])
        ->and(OperatorLog::query()->where('event', 'login')->exists())->toBeFalse()
        ->and($target->fresh()?->last_login)->toBeNull();
});

it('asks for the PIN of a superadmin who set one', function () {
    $actor = Operator::factory()->superadmin()->create(['pin' => '123456']);
    $target = impersonationTarget();

    $this->actingAs($actor)
        ->from(route('operator.index'))
        ->post(route('operator.impersonate', $target->id))
        ->assertRedirect(route('operator.index'))
        ->assertSessionHas('error');
    $this->assertAuthenticatedAs($actor);

    $this->postJson(route('auth.pin.confirm'), ['pin' => '123456'])->assertNoContent();
    $this->post(route('operator.impersonate', $target->id))->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($target);
});

it('refuses an operator who is not a superadmin', function () {
    $actor = Operator::factory()->withPermissions(['operator.read', 'operator.update'])->create();
    $target = impersonationTarget();

    startImpersonating($actor, $target)->assertForbidden();

    $this->assertAuthenticatedAs($actor);
});

it('refuses a target that may not be impersonated', function (Closure $makeTarget) {
    $actor = impersonationSuperadmin();
    $target = $makeTarget($actor);

    startImpersonating($actor, $target)->assertForbidden();

    $this->assertAuthenticatedAs($actor);
    expect(OperatorLog::query()->where('event', 'impersonated')->exists())->toBeFalse();
})->with([
    'superadmin' => [fn (Operator $actor) => Operator::factory()->superadmin()->create()],
    'self' => [fn (Operator $actor) => $actor],
    'blocked' => [fn (Operator $actor) => Operator::factory()->blocked()->create()],
    'inactive' => [fn (Operator $actor) => Operator::factory()->inactive()->create()],
    'archived' => [fn (Operator $actor) => tap(Operator::factory()->create())->delete()],
]);

it('answers 404 for an unknown operator', function () {
    $this->actingAs(impersonationSuperadmin())
        ->post(route('operator.impersonate', 999999))
        ->assertNotFound();
});

it('does not nest impersonations', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();
    $other = Operator::factory()->create();

    startImpersonating($actor, $target);

    /** The target holds no superadmin role, and a second start is refused outright. */
    $this->post(route('operator.impersonate', $other->id))->assertForbidden();

    $this->assertAuthenticatedAs($target);
});

it('switches back to the superadmin and lands on the operator page', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target);

    $this->post(route('impersonate.leave'))
        ->assertRedirect(route('operator.index'))
        ->assertSessionHas('success');

    $this->assertAuthenticatedAs($actor);
    $this->get(route('operator.index'))->assertInertia(fn (Assert $page) => $page->where('auth.impersonator', null));

    $row = OperatorLog::query()->where('event', 'impersonation_ended')->sole();

    expect($row->operator_id)->toBe($actor->id)
        ->and($row->subject_id)->toBe($target->id)
        ->and($row->context?->toArray())->toBe(['reason' => 'left']);
});

it('ends on its own after the configured minutes', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target);

    $this->travel(59)->minutes();
    $this->get(route('home'))->assertOk();
    $this->assertAuthenticatedAs($target);

    $this->travel(1)->minutes();
    $this->get(route('home'))
        ->assertRedirect(route('operator.index'))
        ->assertSessionHas('warning');

    $this->assertAuthenticatedAs($actor);
    expect(OperatorLog::query()->where('event', 'impersonation_ended')->sole()->context?->toArray())->toBe(['reason' => 'expired']);
});

it('never replays an expired form post as the superadmin', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target);
    $this->travel(61)->minutes();

    $this->putJson(route('settings.preferences'), ['locale' => 'id'])->assertStatus(409);

    $this->assertAuthenticatedAs($actor);
});

it('marks every audit row written meanwhile with the impersonator', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target);

    $this->get(route('operator.export', ['format' => 'csv']))->assertOk()->streamedContent();

    $row = OperatorLog::query()->where('event', 'exported')->sole();

    expect($row->operator_id)->toBe($target->id)
        ->and($row->context?->toArray())->toMatchArray(['impersonator_id' => $actor->id]);
});

it('signs both out when the operator signs out', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target);

    $this->post(route('auth.logout'))->assertRedirect(route('auth.login'));

    $this->assertGuest();
    expect(OperatorLog::query()->where('event', 'impersonation_ended')->sole()->context?->toArray())->toBe(['reason' => 'logout'])
        ->and(OperatorLog::query()->where('event', 'logout')->sole()->operator_id)->toBe($actor->id);
});

it('signs out entirely when the superadmin account can no longer be used', function (Closure $spoil) {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();

    startImpersonating($actor, $target);
    $spoil($actor);

    $this->post(route('impersonate.leave'))
        ->assertRedirect(route('auth.login'))
        ->assertSessionHas('error');

    $this->assertGuest();
})->with([
    'blocked' => [fn (Operator $actor) => Operator::query()->whereKey($actor->id)->update(['blocked' => true])],
    'archived' => [fn (Operator $actor) => Operator::query()->whereKey($actor->id)->update(['deleted_at' => now()])],
    'deleted' => [fn (Operator $actor) => Operator::query()->whereKey($actor->id)->forceDelete()],
    'password changed' => [fn (Operator $actor) => Operator::query()->whereKey($actor->id)->update(['password' => bcrypt('changed-elsewhere')])],
]);

it('skips the forced 2FA enrolment of the target', function () {
    $actor = impersonationSuperadmin();
    $role = Role::factory()->withPermissions(['operator.read'])->create(['requires_2fa' => true]);
    $target = Operator::factory()->withRole($role->name)->create();

    startImpersonating($actor, $target);

    $this->get(route('home'))->assertOk();
});

it('does not lock the screen with the target PIN', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget(['pin' => '654321']);

    startImpersonating($actor, $target);

    $this->postJson(route('auth.lock.store'))->assertStatus(422);
    expect(session()->has(PinService::LOCKED))->toBeFalse();
});

it('confirms sensitive actions with the superadmin PIN, not the target PIN', function () {
    $actor = Operator::factory()->superadmin()->create(['pin' => '123456']);
    $target = Operator::factory()->withPermissions(['operator.read', 'operator.delete'])->create(['pin' => '654321']);
    $victim = Operator::factory()->create();

    $this->actingAs($actor)->postJson(route('auth.pin.confirm'), ['pin' => '123456'])->assertNoContent();
    $this->post(route('operator.impersonate', $target->id))->assertRedirect(route('home'));

    $this->postJson(route('auth.pin.confirm'), ['pin' => '654321'])->assertUnprocessable()->assertJsonValidationErrors('pin');
    $this->from(route('operator.index'))->delete(route('operator.destroy', $victim->id))->assertSessionHas('error');
    expect($victim->fresh()?->trashed())->toBeFalse();

    $this->postJson(route('auth.pin.confirm'), ['pin' => '123456'])->assertNoContent();
    $this->from(route('operator.index'))->delete(route('operator.destroy', $victim->id))->assertSessionMissing('error');
    expect($victim->fresh()?->trashed())->toBeTrue();
});

it('shares whether the superadmin has a PIN while impersonating', function (?string $actorPin, ?string $targetPin, bool $shared) {
    $actor = Operator::factory()->superadmin()->create();
    $target = impersonationTarget(['pin' => $targetPin]);

    startImpersonating($actor, $target);
    $actor->forceFill(['pin' => $actorPin])->save();

    $this->get(route('operator.index'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pin', $shared));
})->with([
    'superadmin has one, target not' => ['123456', null, true],
    'target has one, superadmin not' => [null, '654321', false],
]);

it('flags the rows a superadmin may sign in as', function () {
    $actor = impersonationSuperadmin();
    $target = impersonationTarget();
    $blocked = Operator::factory()->blocked()->create(['username' => 'blocked']);
    $other = Operator::factory()->superadmin()->create(['username' => 'other-boss']);

    $rows = collect($this->actingAs($actor)->getJson(route('operator.table'))->assertOk()->json('data.data'))
        ->pluck('impersonable', 'username');

    expect($rows->all())->toEqual([
        'boss' => false,
        'target' => true,
        'blocked' => false,
        'other-boss' => false,
    ]);
});

it('flags no row for an operator who is not a superadmin', function () {
    $actor = Operator::factory()->withPermissions(['operator.read'])->create();
    impersonationTarget();

    $rows = $this->actingAs($actor)->getJson(route('operator.table'))->json('data.data');

    expect(array_column($rows, 'impersonable'))->each->toBeFalse();
});
