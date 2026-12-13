<?php

use App\Models\Operator;
use App\Services\UploadService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Showcase\Support\ShowcaseProfile;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 12:00:00');
    Storage::fake('bucket');
    config(['filesystems.disks.bucket.bucket' => 'pegasus-test']);

    $this->operator = Operator::factory()->withPermissions(['showcase.read'])->create();
    $this->actingAs($this->operator);
});

/**
 * An upload token of `$operator` whose object the browser has already put in the bucket.
 */
function showcaseFormUpload(Operator $operator, string $filename, string $mime, int $bytes = 1024): string
{
    $presigned = app(UploadService::class)->presign($operator, $filename, $mime, $bytes);
    $key = json_decode(decrypt($presigned['token'], false), true)['key'];
    Storage::disk('bucket')->put($key, str_repeat('x', $bytes));

    return $presigned['token'];
}

/**
 * The sample record completed into a valid profile, with a new avatar and one new attachment next to the stored one.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function showcaseFormPayload(Operator $operator, array $overrides = []): array
{
    return array_replace(ShowcaseProfile::record(), [
        'terms' => true,
        'pin' => '123456',
        'voucher' => 'ABCD1234',
        'avatar' => showcaseFormUpload($operator, 'me.png', 'image/png'),
        'attachments' => [ShowcaseProfile::EXISTING_ATTACHMENT, showcaseFormUpload($operator, 'cv.pdf', 'application/pdf')],
    ], $overrides);
}

describe('index', function () {
    it('shows the forms page with the choices and the stored record to start from', function () {
        $this->get(route('showcase.forms'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Showcase::Forms')
                ->has('options.countries', count(ShowcaseProfile::COUNTRIES))
                ->has('options.cities.0', fn (Assert $city) => $city->hasAll(['value', 'label', 'group']))
                ->has('options.plans.0', fn (Assert $plan) => $plan->hasAll(['value', 'label', 'description']))
                ->has('options.days', 7)
                ->has('options.attachments', 1)
                ->where('record.name', 'Ayu Lestari')
                ->where('record.leave_start', '2026-12-24')
                ->where('record.publish_at', '2026-12-11 08:00:00')
                ->where('record.attachments', [ShowcaseProfile::EXISTING_ATTACHMENT])
                ->where('limits.maxAttachments', 3));
    });
});

describe('store', function () {
    it('accepts a valid profile with uploads and nested fields, storing nothing', function () {
        $this->from(route('showcase.forms'))
            ->post(route('showcase.forms.store'), showcaseFormPayload($this->operator))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('showcase.forms'))
            ->assertSessionHas('success');
    });

    it('accepts a new password only when its confirmation matches', function () {
        $payload = showcaseFormPayload($this->operator, ['change_password' => true, 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass']);

        $this->post(route('showcase.forms.store'), $payload)->assertSessionHasNoErrors();
    });

    it('rejects invalid input', function (array $overrides, string $field) {
        $this->from(route('showcase.forms'))
            ->post(route('showcase.forms.store'), showcaseFormPayload($this->operator, $overrides))
            ->assertRedirect(route('showcase.forms'))
            ->assertSessionHasErrors($field);
    })->with([
        'email' => [['email' => 'not-an-email'], 'email'],
        'age under min' => [['age' => 12], 'age'],
        'bio too long' => [['bio' => str_repeat('a', 501)], 'bio'],
        'short password' => [['change_password' => true, 'password' => 'short', 'password_confirmation' => 'short'], 'password'],
        'password unconfirmed' => [['change_password' => true, 'password' => 'secret-pass', 'password_confirmation' => 'other-pass'], 'password'],
        'unknown city' => [['city' => 'paris'], 'city'],
        'unknown skill' => [['skills' => ['laravel', 'cobol']], 'skills.1'],
        'too many tags' => [['tags' => ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i']], 'tags'],
        'tag too long' => [['tags' => [str_repeat('t', 31)]], 'tags.0'],
        'no channel' => [['channels' => []], 'channels'],
        'terms not accepted' => [['terms' => false], 'terms'],
        'range of one value' => [['salary_range' => [10]], 'salary_range'],
        'range upside down' => [['salary_range' => [40, 20]], 'salary_range.1'],
        'birth date today' => [['birth_date' => '2026-12-10'], 'birth_date'],
        'leave ends before it starts' => [['leave_start' => '2026-12-20', 'leave_end' => '2026-12-18'], 'leave_end'],
        'time format' => [['meeting_time' => '25:00'], 'meeting_time'],
        'datetime without seconds' => [['publish_at' => '2026-12-11 08:00'], 'publish_at'],
        'pin with letters' => [['pin' => '12ab56'], 'pin'],
        'short voucher' => [['voucher' => 'ABC'], 'voucher'],
        'avatar not a token' => [['avatar' => 'not-a-token'], 'avatar'],
        'too many attachments' => [['attachments' => ['a', 'b', 'c', 'd']], 'attachments'],
        'unknown attachment path' => [['attachments' => ['showcase/other.pdf']], 'attachments.0'],
        'empty editor markup' => [['about' => '<p> &nbsp; </p>'], 'about'],
        'address without city' => [['address' => ['street' => 'Jl. Braga', 'city' => '']], 'address.city'],
        'no contact' => [['contacts' => []], 'contacts'],
        'contact email' => [['contacts' => [['name' => 'Rizky', 'email' => 'nope', 'relation' => 'friend']]], 'contacts.0.email'],
        'contact relation' => [['contacts' => [['name' => 'Rizky', 'email' => 'r@example.com', 'relation' => 'boss']]], 'contacts.0.relation'],
    ]);

    it('rejects an avatar that is not an image', function () {
        $payload = showcaseFormPayload($this->operator, ['avatar' => showcaseFormUpload($this->operator, 'notes.pdf', 'application/pdf')]);

        $this->post(route('showcase.forms.store'), $payload)->assertSessionHasErrors('avatar');
    });

    it('answers a Precognition request for one field without running the controller', function (string $email, int $status) {
        $response = $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => 'email'])
            ->postJson(route('showcase.forms.store'), ['email' => $email, 'about' => ''])
            ->assertStatus($status)
            ->assertSessionMissing('success');

        if ($status === 422) {
            $response->assertJsonValidationErrors('email')->assertJsonMissingValidationErrors('about');
        } else {
            $response->assertHeader('Precognition-Success', 'true');
        }
    })->with([
        'valid' => ['ayu@example.com', 204],
        'invalid' => ['not-an-email', 422],
    ]);
});

describe('wizard', function () {
    it('accepts a finished wizard', function () {
        $this->from(route('showcase.forms'))
            ->post(route('showcase.forms.wizard'), ['name' => 'Ayu Lestari', 'email' => 'ayu@example.com', 'plan' => 'team', 'seats' => 12, 'agree' => true])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('showcase.forms'))
            ->assertSessionHas('success');
    });

    it('rejects each step\'s invalid input', function (array $payload, array $fields) {
        $this->post(route('showcase.forms.wizard'), $payload)->assertSessionHasErrors($fields);
    })->with([
        'empty' => [[], ['name', 'email', 'plan', 'seats', 'agree']],
        'bad values' => [['name' => 'Ayu', 'email' => 'ayu', 'plan' => 'gold', 'seats' => 51, 'agree' => false], ['email', 'plan', 'seats', 'agree']],
    ]);

    it('validates only the step asked for through Precognition', function () {
        $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => 'name,email'])
            ->postJson(route('showcase.forms.wizard'), ['name' => 'Ayu Lestari', 'email' => 'ayu@example.com'])
            ->assertNoContent();
    });
});

describe('access', function () {
    it('refuses an operator without showcase.read', function (string $method, string $route) {
        $this->actingAs(Operator::factory()->create());

        $this->{$method}(route($route))->assertForbidden();
    })->with([
        'index' => ['get', 'showcase.forms'],
        'store' => ['post', 'showcase.forms.store'],
        'wizard' => ['post', 'showcase.forms.wizard'],
    ]);

    it('sends guests to the login page', function () {
        auth()->logout();

        $this->get(route('showcase.forms'))->assertRedirect(route('auth.login'));
    });
});
