<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('bucket');
});

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function fileManagerActor(array $permissions = ['file-manager.read', 'file-manager.create', 'file-manager.update', 'file-manager.delete']): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

/**
 * Paths that try to leave the disk root or smuggle unsafe bytes.
 *
 * @return array<string, array{string}>
 */
function unsafeFileManagerPaths(): array
{
    return [
        'parent segment' => ['../secret.txt'],
        'nested parent segment' => ['docs/../../secret.txt'],
        'dot segment' => ['docs/./a.txt'],
        'absolute path' => ['/etc/passwd'],
        'backslash' => ['docs\\..\\secret.txt'],
        'null byte' => ["docs/a.txt\0.png"],
        'empty segment' => ['docs//a.txt'],
    ];
}

describe('index', function () {
    it('renders the file browser', function () {
        $this->actingAs(fileManagerActor(['file-manager.read']))
            ->get(route('file-manager.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('FileManager::Index')->has('pageHeader'));
    });

    it('forbids an operator without file-manager.read', function () {
        $this->actingAs(fileManagerActor(['operator.read']))->get(route('file-manager.index'))->assertForbidden();
    });

    it('sends guests to the sign-in page', function () {
        $this->get(route('file-manager.index'))->assertRedirect(route('auth.login'));
    });
});

describe('list', function () {
    it('lists one level with folders first, natural name order, sizes and signed URLs, hiding folder markers', function () {
        $disk = Storage::disk('bucket');
        $disk->put('docs/file10.txt', '1234567890');
        $disk->put('docs/File2.PDF', 'pdf');
        $disk->put('docs/.keep', '');
        $disk->put('docs/inner/deep.txt', 'x');
        $disk->put('docs/archive/.keep', '');
        $disk->put('root.txt', 'r');

        $response = $this->actingAs(fileManagerActor(['file-manager.read']))
            ->getJson(route('file-manager.list', ['path' => 'docs']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.path', 'docs')
            ->assertJsonPath('data.breadcrumb', [['name' => 'docs', 'path' => 'docs']])
            ->assertJsonPath('data.folders', [
                ['name' => 'archive', 'path' => 'docs/archive'],
                ['name' => 'inner', 'path' => 'docs/inner'],
            ]);

        $files = $response->json('data.files');

        expect(array_column($files, 'name'))->toBe(['File2.PDF', 'file10.txt'])
            ->and($files[0])->toMatchArray(['path' => 'docs/File2.PDF', 'size' => 3, 'extension' => 'pdf'])
            ->and($files[1]['last_modified'])->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/')
            ->and($files[1]['url'])->toContain('docs/file10.txt');
    });

    it('lists the root when no path is given and an unknown folder as empty', function () {
        Storage::disk('bucket')->put('a/b.txt', 'b');
        $actor = fileManagerActor(['file-manager.read']);

        $this->actingAs($actor)->getJson(route('file-manager.list'))
            ->assertOk()
            ->assertJsonPath('data.path', '')
            ->assertJsonPath('data.breadcrumb', [])
            ->assertJsonPath('data.folders.0.path', 'a');

        $this->actingAs($actor)->getJson(route('file-manager.list', ['path' => 'missing/folder']))
            ->assertOk()
            ->assertJsonPath('data.folders', [])
            ->assertJsonPath('data.files', []);
    });

    it('rejects a path outside the disk root', function (string $path) {
        $this->actingAs(fileManagerActor(['file-manager.read']))
            ->getJson(route('file-manager.list', ['path' => $path]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');
    })->with(unsafeFileManagerPaths());

    it('forbids the listing without file-manager.read', function () {
        $this->actingAs(fileManagerActor(['operator.read']))->getJson(route('file-manager.list'))->assertForbidden();
    });
});

describe('store', function () {
    it('uploads files under their original names into the folder and audits it', function () {
        $actor = fileManagerActor(['file-manager.create']);

        $this->actingAs($actor)
            ->postJson(route('file-manager.store'), [
                'path' => 'docs',
                'files' => [UploadedFile::fake()->create('report.pdf', 10), UploadedFile::fake()->image('photo.png')],
            ])
            ->assertOk()
            ->assertJsonPath('data.paths', ['docs/report.pdf', 'docs/photo.png']);

        Storage::disk('bucket')->assertExists(['docs/report.pdf', 'docs/photo.png']);

        $log = OperatorLog::query()->where('event', 'created')->sole();
        expect($log->operator_id)->toBe($actor->id)
            ->and($log->context)->toMatchArray(['module' => 'file-manager', 'action' => 'upload', 'paths' => ['docs/report.pdf', 'docs/photo.png']]);
    });

    it('uploads into the root when no path is given', function () {
        $this->actingAs(fileManagerActor(['file-manager.create']))
            ->postJson(route('file-manager.store'), ['files' => [UploadedFile::fake()->create('a.txt', 1)]])
            ->assertOk();

        Storage::disk('bucket')->assertExists('a.txt');
    });

    it('rejects a missing file list and files over 50 MB', function () {
        $actor = fileManagerActor(['file-manager.create']);

        $this->actingAs($actor)->postJson(route('file-manager.store'), ['path' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('files');

        $this->actingAs($actor)->postJson(route('file-manager.store'), ['files' => [UploadedFile::fake()->create('big.zip', 51201)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('files.0');

        expect(Storage::disk('bucket')->allFiles())->toBe([]);
    });

    it('rejects an upload whose name would leave the folder', function (string $name) {
        $this->actingAs(fileManagerActor(['file-manager.create']))
            ->postJson(route('file-manager.store'), ['path' => 'docs', 'files' => [UploadedFile::fake()->create($name, 1)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('files.0');

        expect(Storage::disk('bucket')->allFiles())->toBe([]);
    })->with(['parent segment' => ['..'], 'folder marker' => ['.keep']]);

    it('rejects an upload into a folder outside the disk root', function (string $path) {
        $this->actingAs(fileManagerActor(['file-manager.create']))
            ->postJson(route('file-manager.store'), ['path' => $path, 'files' => [UploadedFile::fake()->create('a.txt', 1)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');

        expect(Storage::disk('bucket')->allFiles())->toBe([]);
    })->with(unsafeFileManagerPaths());

    it('forbids uploads without file-manager.create', function () {
        $this->actingAs(fileManagerActor(['file-manager.read']))
            ->postJson(route('file-manager.store'), ['files' => [UploadedFile::fake()->create('a.txt', 1)]])
            ->assertForbidden();

        expect(Storage::disk('bucket')->allFiles())->toBe([]);
    });
});

describe('folder', function () {
    it('creates a folder through a hidden marker and redirects back with a flash message', function () {
        $this->actingAs(fileManagerActor(['file-manager.create']))
            ->from(route('file-manager.index'))
            ->post(route('file-manager.folder'), ['path' => 'docs', 'name' => '  Invoices 2026  '])
            ->assertRedirect(route('file-manager.index'))
            ->assertSessionHas('success', 'Folder created.');

        Storage::disk('bucket')->assertExists('docs/Invoices 2026/.keep');
        expect(OperatorLog::query()->where('event', 'created')->sole()->context)->toMatchArray(['action' => 'folder', 'path' => 'docs/Invoices 2026']);
    });

    it('refuses a name already taken by a file or folder', function (string $existing) {
        Storage::disk('bucket')->put($existing, 'x');

        $this->actingAs(fileManagerActor(['file-manager.create']))
            ->post(route('file-manager.folder'), ['path' => '', 'name' => 'taken'])
            ->assertSessionHasErrors(['name' => 'A file or folder with this name already exists.']);
    })->with(['file' => ['taken'], 'folder' => ['taken/inside.txt']]);

    it('refuses an unsafe folder name', function (string $name) {
        $this->actingAs(fileManagerActor(['file-manager.create']))
            ->post(route('file-manager.folder'), ['path' => '', 'name' => $name])
            ->assertSessionHasErrors('name');

        expect(Storage::disk('bucket')->allFiles())->toBe([]);
    })->with(['slash' => ['a/b'], 'backslash' => ['a\\b'], 'parent' => ['..'], 'dot' => ['.'], 'null byte' => ["a\0b"], 'marker' => ['.keep']]);

    it('refuses a parent folder outside the disk root', function (string $path) {
        $this->actingAs(fileManagerActor(['file-manager.create']))
            ->post(route('file-manager.folder'), ['path' => $path, 'name' => 'x'])
            ->assertSessionHasErrors('path');

        expect(Storage::disk('bucket')->allFiles())->toBe([]);
    })->with(unsafeFileManagerPaths());

    it('forbids folder creation without file-manager.create', function () {
        $this->actingAs(fileManagerActor(['file-manager.read']))
            ->post(route('file-manager.folder'), ['name' => 'x'])
            ->assertForbidden();
    });
});

describe('rename', function () {
    it('renames a file in place and audits it', function () {
        Storage::disk('bucket')->put('docs/old.txt', 'content');

        $this->actingAs(fileManagerActor(['file-manager.update']))
            ->patch(route('file-manager.rename'), ['path' => 'docs/old.txt', 'type' => 'file', 'name' => 'new.txt'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Renamed.');

        Storage::disk('bucket')->assertMissing('docs/old.txt');
        expect(Storage::disk('bucket')->get('docs/new.txt'))->toBe('content')
            ->and(OperatorLog::query()->where('event', 'updated')->sole()->context)->toMatchArray(['from' => 'docs/old.txt', 'to' => 'docs/new.txt']);
    });

    it('renames a folder with everything inside it', function () {
        $disk = Storage::disk('bucket');
        $disk->put('photos/.keep', '');
        $disk->put('photos/a.jpg', 'a');
        $disk->put('photos/2026/b.jpg', 'b');

        $this->actingAs(fileManagerActor(['file-manager.update']))
            ->patch(route('file-manager.rename'), ['path' => 'photos', 'type' => 'folder', 'name' => 'pictures'])
            ->assertSessionHasNoErrors();

        expect($disk->allFiles('pictures'))->toEqualCanonicalizing(['pictures/.keep', 'pictures/a.jpg', 'pictures/2026/b.jpg'])
            ->and($disk->directoryExists('photos'))->toBeFalse()
            ->and($disk->get('pictures/2026/b.jpg'))->toBe('b');
    });

    it('refuses a name already taken in the same folder', function () {
        Storage::disk('bucket')->put('a.txt', 'a');
        Storage::disk('bucket')->put('b.txt', 'b');

        $this->actingAs(fileManagerActor(['file-manager.update']))
            ->patch(route('file-manager.rename'), ['path' => 'a.txt', 'type' => 'file', 'name' => 'b.txt'])
            ->assertSessionHasErrors('name');

        expect(Storage::disk('bucket')->get('b.txt'))->toBe('b');
    });

    it('refuses a new name that would move the entry elsewhere', function (string $name) {
        Storage::disk('bucket')->put('docs/a.txt', 'a');

        $this->actingAs(fileManagerActor(['file-manager.update']))
            ->patch(route('file-manager.rename'), ['path' => 'docs/a.txt', 'type' => 'file', 'name' => $name])
            ->assertSessionHasErrors('name');

        Storage::disk('bucket')->assertExists('docs/a.txt');
    })->with(['parent' => ['..'], 'slash' => ['../a.txt'], 'backslash' => ['..\\a.txt']]);

    it('refuses a source path outside the disk root', function (string $path) {
        $this->actingAs(fileManagerActor(['file-manager.update']))
            ->patch(route('file-manager.rename'), ['path' => $path, 'type' => 'file', 'name' => 'x.txt'])
            ->assertSessionHasErrors('path');
    })->with(unsafeFileManagerPaths());

    it('forbids renaming without file-manager.update', function () {
        Storage::disk('bucket')->put('a.txt', 'a');

        $this->actingAs(fileManagerActor(['file-manager.read', 'file-manager.create']))
            ->patch(route('file-manager.rename'), ['path' => 'a.txt', 'type' => 'file', 'name' => 'b.txt'])
            ->assertForbidden();

        Storage::disk('bucket')->assertExists('a.txt');
    });
});

describe('destroy', function () {
    it('deletes the selected files and folders recursively and audits it', function () {
        $disk = Storage::disk('bucket');
        $disk->put('keep.txt', 'k');
        $disk->put('gone.txt', 'g');
        $disk->put('old/.keep', '');
        $disk->put('old/deep/x.txt', 'x');

        $this->actingAs(fileManagerActor(['file-manager.delete']))
            ->delete(route('file-manager.destroy'), ['items' => [
                ['path' => 'gone.txt', 'type' => 'file'],
                ['path' => 'old', 'type' => 'folder'],
            ]])
            ->assertRedirect()
            ->assertSessionHas('success', '2 items deleted.');

        expect($disk->allFiles())->toBe(['keep.txt'])
            ->and(OperatorLog::query()->where('event', 'deleted')->sole()->context)->toMatchArray(['paths' => ['gone.txt', 'old']]);
    });

    it('rejects an empty selection and entries outside the disk root', function (string $path) {
        Storage::disk('bucket')->put('a.txt', 'a');
        $actor = fileManagerActor(['file-manager.delete']);

        $this->actingAs($actor)->delete(route('file-manager.destroy'), ['items' => []])->assertSessionHasErrors('items');
        $this->actingAs($actor)
            ->delete(route('file-manager.destroy'), ['items' => [['path' => $path, 'type' => 'folder']]])
            ->assertSessionHasErrors('items.0.path');

        Storage::disk('bucket')->assertExists('a.txt');
    })->with(unsafeFileManagerPaths());

    it('refuses to delete the disk root', function () {
        Storage::disk('bucket')->put('a.txt', 'a');

        $this->actingAs(fileManagerActor(['file-manager.delete']))
            ->delete(route('file-manager.destroy'), ['items' => [['path' => '', 'type' => 'folder']]])
            ->assertSessionHasErrors('items.0.path');

        Storage::disk('bucket')->assertExists('a.txt');
    });

    it('forbids deleting without file-manager.delete', function () {
        Storage::disk('bucket')->put('a.txt', 'a');

        $this->actingAs(fileManagerActor(['file-manager.read', 'file-manager.update']))
            ->delete(route('file-manager.destroy'), ['items' => [['path' => 'a.txt', 'type' => 'file']]])
            ->assertForbidden();

        Storage::disk('bucket')->assertExists('a.txt');
    });
});

describe('download', function () {
    it('redirects to a short-lived signed URL of the file', function () {
        Storage::disk('bucket')->put('docs/a.pdf', 'pdf');

        $response = $this->actingAs(fileManagerActor(['file-manager.read']))
            ->get(route('file-manager.download', ['path' => 'docs/a.pdf']))
            ->assertRedirect();

        expect($response->headers->get('Location'))->toContain('docs/a.pdf')->toContain('expiration=');
    });

    it('rejects a path outside the disk root', function (string $path) {
        $this->actingAs(fileManagerActor(['file-manager.read']))
            ->getJson(route('file-manager.download', ['path' => $path]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');
    })->with(unsafeFileManagerPaths());

    it('forbids the download without file-manager.read', function () {
        $this->actingAs(fileManagerActor(['operator.read']))
            ->get(route('file-manager.download', ['path' => 'a.pdf']))
            ->assertForbidden();
    });
});

describe('assets proxy', function () {
    it('streams a nested object publicly with its MIME type, inline for passive types', function () {
        Storage::disk('bucket')->put('img/logo.png', 'png-bytes');

        $response = $this->get('/assets/img/logo.png')->assertOk();

        expect($response->streamedContent())->toBe('png-bytes')
            ->and($response->headers->get('Content-Type'))->toBe('image/png')
            ->and($response->headers->get('Content-Disposition'))->toStartWith('inline;')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });

    it('forces active content such as HTML and SVG to download', function (string $path) {
        Storage::disk('bucket')->put($path, '<script>alert(1)</script>');

        $response = $this->get('/assets/'.$path)->assertOk();

        expect($response->headers->get('Content-Disposition'))->toStartWith('attachment;');
    })->with(['html' => ['page.html'], 'svg' => ['icon.svg']]);

    it('answers 404 for a missing object', function () {
        $this->get('/assets/missing.png')->assertNotFound();
    });

    it('answers 404 for a path outside the disk root', function (string $path) {
        $outside = Storage::disk('bucket')->path('').'/../outside.txt';
        file_put_contents($outside, 'secret');

        try {
            $this->get('/assets/'.$path)->assertNotFound();
        } finally {
            unlink($outside);
        }
    })->with([
        'encoded parent' => ['..%2Foutside.txt'],
        'nested encoded parent' => ['docs/%2E%2E/%2E%2E/outside.txt'],
        'backslash' => ['..%5Coutside.txt'],
        'null byte' => ['a.txt%00.png'],
    ]);
});
