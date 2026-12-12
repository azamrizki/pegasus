<?php

use App\Models\Operator;
use App\Services\UploadService;
use Database\Seeders\ModuleSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('bucket');
    config(['filesystems.disks.bucket.bucket' => 'pegasus-test']);

    $this->operator = Operator::factory()->withPermissions(['showcase.read'])->create();
    $this->actingAs($this->operator);
});

/**
 * An upload token of `$operator` whose object the browser has already put in the bucket.
 */
function showcaseUpload(Operator $operator, string $filename, string $mime, int $bytes = 1024): string
{
    $presigned = app(UploadService::class)->presign($operator, $filename, $mime, $bytes);
    $key = json_decode(decrypt($presigned['token'], false), true)['key'];
    Storage::disk('bucket')->put($key, str_repeat('x', $bytes));

    return $presigned['token'];
}

describe('index', function () {
    it('shows the overview under the Showcase menu entry', function () {
        $this->seed(ModuleSeeder::class);

        $this->get(route('showcase.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Showcase::Index')
                ->where('pageHeader.icon', 'tabler:components'));
    });
});

describe('elements', function () {
    it('shows the elements reference', function () {
        $this->get(route('showcase.elements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Showcase::Elements'));
    });
});

describe('ui', function () {
    it('shows the ui components under the section title and description', function () {
        $this->seed(ModuleSeeder::class);

        $this->get(route('showcase.ui'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Showcase::Ui')
                ->where('pageHeader.label', fn (string $label): bool => str_ends_with($label, '> '.__('messages.showcase.sections.ui.title')))
                ->where('pageHeader.description', __('messages.showcase.sections.ui.description')));
    });
});

describe('submit', function () {
    it('accepts the fields an example sends and names them in the flash', function () {
        $this->from(route('showcase.elements'))
            ->post(route('showcase.elements.submit'), ['username' => 'ayu_lestari', 'email' => 'ayu@example.com'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('showcase.elements'))
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'username, email'));
    });

    it('accepts uploaded files and rich text', function () {
        $this->post(route('showcase.elements.submit'), [
            'avatar' => showcaseUpload($this->operator, 'me.png', 'image/png'),
            'attachments' => [showcaseUpload($this->operator, 'cv.pdf', 'application/pdf')],
            'about' => '<p>Hello <strong>world</strong></p>',
        ])->assertSessionHasNoErrors();
    });

    it('rejects invalid input', function (array $payload, string $field) {
        $this->post(route('showcase.elements.submit'), $payload)->assertSessionHasErrors($field);
    })->with([
        'reserved username' => [['username' => 'admin'], 'username'],
        'username with spaces' => [['username' => 'ayu lestari'], 'username'],
        'email' => [['email' => 'not-an-email'], 'email'],
        'website scheme' => [['website' => 'ftp://example.com'], 'website'],
        'avatar not a token' => [['avatar' => 'not-a-token'], 'avatar'],
        'too many attachments' => [['attachments' => ['a', 'b', 'c', 'd']], 'attachments'],
        'empty editor markup' => [['about' => '<p> &nbsp; </p>'], 'about'],
    ]);

    it('rejects an avatar that is not an image', function () {
        $this->post(route('showcase.elements.submit'), ['avatar' => showcaseUpload($this->operator, 'notes.pdf', 'application/pdf')])
            ->assertSessionHasErrors('avatar');
    });

    it('answers a Precognition request for one field only', function (string $username, int $status) {
        $response = $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => 'username'])
            ->postJson(route('showcase.elements.submit'), ['username' => $username, 'email' => 'nope'])
            ->assertStatus($status);

        if ($status === 422) {
            $response->assertJsonValidationErrors('username')->assertJsonMissingValidationErrors('email');
        }
    })->with([
        'free' => ['ayu', 204],
        'reserved' => ['root', 422],
    ]);
});

describe('access', function () {
    it('refuses an operator without showcase.read', function (string $method, string $route) {
        $this->actingAs(Operator::factory()->create());

        $this->{$method}(route($route))->assertForbidden();
    })->with([
        'index' => ['get', 'showcase.index'],
        'elements' => ['get', 'showcase.elements'],
        'ui' => ['get', 'showcase.ui'],
        'submit' => ['post', 'showcase.elements.submit'],
    ]);

    it('sends guests to the login page', function (string $route) {
        auth()->logout();

        $this->get(route($route))->assertRedirect(route('auth.login'));
    })->with(['showcase.index', 'showcase.elements', 'showcase.ui']);
});
