<?php

use App\Models\Operator;
use App\Services\UploadService;
use App\Support\Upload\PendingUpload;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

beforeEach(function () {
    Storage::fake('bucket');
    config(['filesystems.disks.bucket.bucket' => 'pegasus-test']);
});

/**
 * Presign a file for `$operator` and, unless told otherwise, put its bytes where the browser would.
 *
 * @return array{token: string, key: string}
 */
function uploadServicePresigned(Operator $operator, string $filename = 'Photo One.PNG', string $contents = 'png-bytes', bool $upload = true): array
{
    $presigned = app(UploadService::class)->presign($operator, $filename, 'image/png', strlen($contents));
    $key = json_decode(decrypt($presigned['token'], false), true)['key'];

    if ($upload) {
        Storage::disk('bucket')->put($key, $contents);
    }

    return ['token' => $presigned['token'], 'key' => $key];
}

describe('presign', function () {
    it('signs a PUT under the operator\'s temporary folder with a safe name and the Content-Type to send', function () {
        $operator = Operator::factory()->create();

        $presigned = app(UploadService::class)->presign($operator, '../My Résumé (final).PDF', 'application/pdf', 1234);
        $payload = json_decode(decrypt($presigned['token'], false), true);

        expect($payload['key'])->toMatch('#^tmp/uploads/'.$operator->id.'/[0-9a-f-]{36}/my-resume-final\.pdf$#')
            ->and($payload)->toMatchArray(['name' => 'my-resume-final.pdf', 'mime' => 'application/pdf', 'size' => 1234, 'operator' => $operator->id])
            ->and($presigned['url'])->toContain($payload['key'])
            ->and($presigned['headers'])->toBe(['Content-Type' => 'application/pdf']);
    });

    it('refuses with 503 while the bucket has no name', function () {
        config(['filesystems.disks.bucket.bucket' => '']);

        app(UploadService::class)->presign(Operator::factory()->create(), 'a.png', 'image/png', 10);
    })->throws(ServiceUnavailableHttpException::class);
});

describe('resolve', function () {
    it('describes an uploaded object with its real size', function () {
        $operator = Operator::factory()->create();
        $upload = uploadServicePresigned($operator, contents: str_repeat('x', 42));

        $pending = app(UploadService::class)->resolve($upload['token'], $operator);

        expect($pending)->toBeInstanceOf(PendingUpload::class)
            ->and($pending->key)->toBe($upload['key'])
            ->and($pending->name)->toBe('photo-one.png')
            ->and($pending->size)->toBe(42)
            ->and($pending->operatorId)->toBe($operator->id);
    });

    it('rejects a token that is not usable', function (string $case) {
        $operator = Operator::factory()->create();
        $upload = uploadServicePresigned($operator, upload: $case !== 'object missing');
        $token = $upload['token'];

        if ($case === 'other operator') {
            $operator = Operator::factory()->create();
        }

        if ($case === 'expired') {
            $this->travel(25)->hours();
        }

        if ($case === 'garbage') {
            $token = 'not-a-token';
        }

        expect(app(UploadService::class)->resolve($token, $operator))->toBeNull();
    })->with(['object missing', 'other operator', 'expired', 'garbage']);
});

describe('persist', function () {
    it('moves the object into the directory under its uuid and name', function () {
        $operator = Operator::factory()->create();
        $upload = uploadServicePresigned($operator);

        $path = app(UploadService::class)->persist($upload['token'], $operator, '/brands/logos/');

        expect($path)->toMatch('#^brands/logos/[0-9a-f-]{36}-photo-one\.png$#');
        Storage::disk('bucket')->assertExists($path);
        Storage::disk('bucket')->assertMissing($upload['key']);
    });

    it('refuses an invalid token', function () {
        app(UploadService::class)->persist('nope', Operator::factory()->create(), 'brands');
    })->throws(InvalidArgumentException::class);
});

describe('sync', function () {
    it('keeps the current file when it is submitted unchanged', function () {
        Storage::disk('bucket')->put('brands/old.png', 'old');

        $path = app(UploadService::class)->sync('brands/old.png', 'brands/old.png', Operator::factory()->create(), 'brands');

        expect($path)->toBe('brands/old.png');
        Storage::disk('bucket')->assertExists('brands/old.png');
    });

    it('replaces the current file with a new upload', function () {
        $operator = Operator::factory()->create();
        Storage::disk('bucket')->put('brands/old.png', 'old');
        $upload = uploadServicePresigned($operator);

        $path = app(UploadService::class)->sync('brands/old.png', $upload['token'], $operator, 'brands');

        expect($path)->toStartWith('brands/');
        Storage::disk('bucket')->assertExists($path);
        Storage::disk('bucket')->assertMissing('brands/old.png');
    });

    it('deletes the current file when the field is cleared', function (?string $submitted) {
        Storage::disk('bucket')->put('brands/old.png', 'old');

        $path = app(UploadService::class)->sync('brands/old.png', $submitted, Operator::factory()->create(), 'brands');

        expect($path)->toBeNull();
        Storage::disk('bucket')->assertMissing('brands/old.png');
    })->with([null, '']);

    it('keeps, adds and removes the files of a multi-file field in the submitted order', function () {
        $operator = Operator::factory()->create();
        Storage::disk('bucket')->put('gallery/a.png', 'a');
        Storage::disk('bucket')->put('gallery/b.png', 'b');
        $upload = uploadServicePresigned($operator);

        $paths = app(UploadService::class)->syncMany(['gallery/a.png', 'gallery/b.png'], [$upload['token'], 'gallery/b.png'], $operator, 'gallery');

        expect($paths)->toHaveCount(2)
            ->and($paths[0])->toMatch('#^gallery/[0-9a-f-]{36}-photo-one\.png$#')
            ->and($paths[1])->toBe('gallery/b.png');
        Storage::disk('bucket')->assertMissing('gallery/a.png');
        Storage::disk('bucket')->assertExists('gallery/b.png');
    });
});

describe('prune', function () {
    it('deletes only the temporary objects older than the token lifetime', function () {
        $disk = Storage::disk('bucket');
        $disk->put('tmp/uploads/1/old/a.png', 'a');
        $disk->put('tmp/uploads/1/new/b.png', 'b');
        $disk->put('brands/kept.png', 'c');
        touch($disk->path('tmp/uploads/1/old/a.png'), now()->subHours(25)->getTimestamp());
        touch($disk->path('brands/kept.png'), now()->subHours(25)->getTimestamp());

        expect(app(UploadService::class)->prune())->toBe(1);
        $disk->assertMissing('tmp/uploads/1/old/a.png');
        $disk->assertExists('tmp/uploads/1/new/b.png');
        $disk->assertExists('brands/kept.png');
    });
});
