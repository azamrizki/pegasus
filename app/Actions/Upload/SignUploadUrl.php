<?php

namespace App\Actions\Upload;

use App\Support\Upload\UploadDisk;
use DateTimeInterface;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\Factory;

/**
 * Signs a presigned PUT URL the browser uploads one object with.
 */
final class SignUploadUrl
{
    public function __construct(
        private readonly Factory $factory,
        #[Config('uploads.disk')] private readonly string $disk,
    ) {}

    /**
     * A URL that accepts a PUT of `$key` until `$expiresAt`, and the headers the signature covers.
     * Signing is local: no request reaches the bucket.
     *
     * @return array{url: string, headers: array<string, mixed>}
     */
    public function handle(string $key, DateTimeInterface $expiresAt): array
    {
        $signed = UploadDisk::resolve($this->factory, $this->disk)
            ->temporaryUploadUrl($key, $expiresAt);

        return [
            'url' => (string) $signed['url'],
            'headers' => (array) ($signed['headers'] ?? []),
        ];
    }
}
