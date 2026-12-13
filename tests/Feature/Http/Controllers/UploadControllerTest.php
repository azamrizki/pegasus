<?php

use App\Models\Operator;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('bucket');
    config(['filesystems.disks.bucket.bucket' => 'pegasus-test', 'uploads.max_size_kb' => 100]);
});

it('signs a PUT URL for a signed-in operator', function () {
    $this->actingAs(Operator::factory()->create())
        ->postJson(route('uploads.presign'), ['filename' => 'logo.png', 'mime' => 'image/png', 'size' => 2048])
        ->assertOk()
        ->assertJsonStructure(['url', 'headers', 'token'])
        ->assertJsonPath('headers.Content-Type', 'image/png');
});

it('validates the file description', function (array $payload, string $field) {
    $this->actingAs(Operator::factory()->create())
        ->postJson(route('uploads.presign'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'missing name' => [['mime' => 'image/png', 'size' => 10], 'filename'],
    'malformed mime' => [['filename' => 'a.png', 'mime' => 'png', 'size' => 10], 'mime'],
    'empty file' => [['filename' => 'a.png', 'mime' => 'image/png', 'size' => 0], 'size'],
    'over the limit' => [['filename' => 'a.png', 'mime' => 'image/png', 'size' => 100 * 1024 + 1], 'size'],
]);

it('answers 503 while the bucket is not configured', function () {
    config(['filesystems.disks.bucket.bucket' => '']);

    $this->actingAs(Operator::factory()->create())
        ->postJson(route('uploads.presign'), ['filename' => 'a.png', 'mime' => 'image/png', 'size' => 10])
        ->assertStatus(503)
        ->assertJsonPath('message', __('messages.upload.unavailable'));
});

it('refuses guests', function () {
    $this->postJson(route('uploads.presign'), ['filename' => 'a.png', 'mime' => 'image/png', 'size' => 10])->assertUnauthorized();
});
