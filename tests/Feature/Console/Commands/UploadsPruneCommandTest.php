<?php

use Illuminate\Support\Facades\Storage;

it('deletes the temporary uploads whose token expired', function () {
    Storage::fake('bucket');
    config(['filesystems.disks.bucket.bucket' => 'pegasus-test']);
    $disk = Storage::disk('bucket');
    $disk->put('tmp/uploads/1/old/a.png', 'a');
    $disk->put('tmp/uploads/1/new/b.png', 'b');
    touch($disk->path('tmp/uploads/1/old/a.png'), now()->subDays(2)->getTimestamp());

    $this->artisan('uploads:prune')
        ->expectsOutputToContain('Deleted 1 stale upload(s).')
        ->assertSuccessful();

    $disk->assertMissing('tmp/uploads/1/old/a.png');
    $disk->assertExists('tmp/uploads/1/new/b.png');
});

it('does nothing while the bucket is not configured', function () {
    config(['filesystems.disks.bucket.bucket' => '']);

    $this->artisan('uploads:prune')
        ->expectsOutputToContain('not configured')
        ->assertSuccessful();
});
