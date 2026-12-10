<?php

namespace App\Services;

use App\Actions\Upload\DeleteStaleUploads;
use App\Actions\Upload\DeleteStoredObject;
use App\Actions\Upload\FindStoredObject;
use App\Actions\Upload\MoveStoredObject;
use App\Actions\Upload\SignUploadUrl;
use App\Models\Operator;
use App\Support\Upload\PendingUpload;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Direct browser uploads to the uploads disk (config/uploads.php, the S3 `bucket` disk).
 *
 * 1. `presign()` hands the browser a presigned PUT URL under `tmp/uploads/{operator}/{uuid}/` and an encrypted
 *    token describing the object.
 * 2. The form submits the token; `PendingUploadRule` checks it through `resolve()`.
 * 3. Saving the record calls `persist()` (or `sync()` / `syncMany()` on edit), which moves the object to its final
 *    folder and returns the path to store.
 *
 * Objects never saved are deleted by `prune()` (`uploads:prune`, hourly) once their token expired.
 */
final readonly class UploadService
{
    public function __construct(
        private SignUploadUrl $signUploadUrl,
        private FindStoredObject $findStoredObject,
        private MoveStoredObject $moveStoredObject,
        private DeleteStoredObject $deleteStoredObject,
        private DeleteStaleUploads $deleteStaleUploads,
        private Encrypter $encrypter,
        private ConfigRepository $configRepository,
        private Translator $translator,
    ) {}

    /**
     * Whether the uploads disk can take files: an S3 disk needs a bucket name.
     */
    public function isConfigured(): bool
    {
        $disk = $this->configRepository
            ->get('filesystems.disks.'.$this->disk());

        if (! is_array($disk)) {
            return false;
        }

        return ($disk['driver'] ?? null) !== 's3' || filled($disk['bucket'] ?? null);
    }

    /**
     * The largest upload in kilobytes.
     */
    public function maxSizeKb(): int
    {
        $maxSizeKb = $this->configRepository
            ->get('uploads.max_size_kb', 10240);

        return is_numeric($maxSizeKb) ? (int) $maxSizeKb : 10240;
    }

    /**
     * A presigned PUT URL for one file of `$operator`, the headers the browser must send with it, and the
     * token the form submits once the PUT succeeded.
     *
     * @return array{url: string, headers: array<string, string>, token: string}
     *
     * @throws ServiceUnavailableHttpException When the uploads disk is not configured.
     */
    public function presign(Operator $operator, string $filename, string $mime, int $size): array
    {
        $isConfigured = $this->isConfigured();

        if (! $isConfigured) {
            throw new ServiceUnavailableHttpException(null, $this->translate('messages.upload.unavailable'));
        }

        $uuid = (string) Str::uuid();
        $name = $this->safeName($filename);
        $key = $this->tmpPrefix().'/'.$operator->getKey().'/'.$uuid.'/'.$name;

        $presignMinutes = $this->configRepository
            ->get('uploads.presign_minutes', 10);
        $tokenHours = $this->configRepository
            ->get('uploads.token_hours', 24);

        $signed = $this->signUploadUrl
            ->handle($key, now()->addMinutes(is_numeric($presignMinutes) ? (int) $presignMinutes : 10));

        $payload = (string) json_encode([
            'key' => $key,
            'uuid' => $uuid,
            'name' => $name,
            'mime' => $mime,
            'size' => $size,
            'operator' => (int) $operator->getKey(),
            'expires' => now()->addHours(is_numeric($tokenHours) ? (int) $tokenHours : 24)->getTimestamp(),
        ]);

        $token = $this->encrypter
            ->encrypt($payload, false);

        return [
            'url' => $signed['url'],
            'headers' => $this->browserHeaders($signed['headers'], $mime),
            'token' => $token,
        ];
    }

    /**
     * The upload behind `$token` when it was issued to `$operator`, has not expired and its object exists;
     * null otherwise. The size is the object's real size on the disk.
     */
    public function resolve(string $token, Operator $operator): ?PendingUpload
    {
        $payload = $this->decode($token);

        if ($payload === null || $payload['operator'] !== (int) $operator->getKey() || $payload['expires'] <= now()->getTimestamp()) {
            return null;
        }

        $isConfigured = $this->isConfigured();

        if (! $isConfigured) {
            return null;
        }

        $stored = $this->findStoredObject
            ->handle($payload['key']);

        if ($stored === null) {
            return null;
        }

        return new PendingUpload(
            key: $payload['key'],
            uuid: $payload['uuid'],
            name: $payload['name'],
            mime: $payload['mime'],
            size: $stored['size'],
            operatorId: $payload['operator'],
            expiresAt: CarbonImmutable::createFromTimestamp($payload['expires']),
        );
    }

    /**
     * Whether `$value` looks like an upload token rather than a stored path (it decrypts).
     */
    public function isToken(string $value): bool
    {
        return $this->decode($value) !== null;
    }

    /**
     * Move the upload behind `$token` to `{$directory}/{uuid}-{name}` and return that path.
     *
     * @throws InvalidArgumentException When the token is invalid, expired, not `$operator`'s or its object is gone.
     * @throws RuntimeException When the disk refuses the move.
     */
    public function persist(string $token, Operator $operator, string $directory): string
    {
        $pendingUpload = $this->resolve($token, $operator);

        if ($pendingUpload === null) {
            throw new InvalidArgumentException('The upload token is invalid or expired.');
        }

        $path = trim($directory, '/').'/'.$pendingUpload->uuid.'-'.$pendingUpload->name;

        $isMoved = $this->moveStoredObject
            ->handle($pendingUpload->key, $path);

        if (! $isMoved) {
            throw new RuntimeException("The upload could not be moved to [{$path}].");
        }

        return $path;
    }

    /**
     * The new value of a single-file column on save: `$submitted` equal to `$current` keeps it, a token is
     * persisted and replaces (deletes) the current file, null or '' deletes the current file.
     *
     * @throws InvalidArgumentException When `$submitted` is neither the current path nor a valid token.
     * @throws RuntimeException When the disk refuses the move.
     */
    public function sync(?string $current, ?string $submitted, Operator $operator, string $directory): ?string
    {
        if ($submitted !== null && $submitted !== '' && $submitted === $current) {
            return $current;
        }

        $path = $submitted === null || $submitted === '' ? null : $this->persist($submitted, $operator, $directory);

        if ($current !== null && $current !== '') {
            $this->delete($current);
        }

        return $path;
    }

    /**
     * The new value of a multi-file column on save: submitted values found in `$current` are kept, the others
     * are tokens and get persisted, and current files no longer submitted are deleted. Order follows `$submitted`.
     *
     * @param  list<string>  $current
     * @param  list<string>  $submitted
     * @return list<string>
     *
     * @throws InvalidArgumentException When a submitted value is neither a current path nor a valid token.
     * @throws RuntimeException When the disk refuses a move.
     */
    public function syncMany(array $current, array $submitted, Operator $operator, string $directory): array
    {
        $paths = [];

        foreach ($submitted as $value) {
            $paths[] = in_array($value, $current, true) ? $value : $this->persist($value, $operator, $directory);
        }

        foreach (array_diff($current, $paths) as $removed) {
            $this->delete($removed);
        }

        return $paths;
    }

    /**
     * Delete a stored file (a record lost it, or the record itself was deleted).
     */
    public function delete(string $path): bool
    {
        return $this->deleteStoredObject
            ->handle($path);
    }

    /**
     * Delete the temporary uploads whose token has expired.
     *
     * @return int How many objects were deleted.
     */
    public function prune(): int
    {
        $tokenHours = $this->configRepository
            ->get('uploads.token_hours', 24);
        $before = now()->subHours(is_numeric($tokenHours) ? (int) $tokenHours : 24)->getTimestamp();

        return $this->deleteStaleUploads
            ->handle($this->tmpPrefix(), $before);
    }

    /**
     * The token's payload, or null when it does not decrypt or has the wrong shape.
     *
     * @return array{key: string, uuid: string, name: string, mime: string, size: int, operator: int, expires: int}|null
     */
    private function decode(string $token): ?array
    {
        try {
            $json = $this->encrypter
                ->decrypt($token, false);
        } catch (DecryptException) {
            return null;
        }

        $payload = is_string($json) ? json_decode($json, true) : null;

        if (! is_array($payload)) {
            return null;
        }

        foreach (['key', 'uuid', 'name', 'mime'] as $field) {
            if (! is_string($payload[$field] ?? null)) {
                return null;
            }
        }

        foreach (['size', 'operator', 'expires'] as $field) {
            if (! is_int($payload[$field] ?? null)) {
                return null;
            }
        }

        /** @var array{key: string, uuid: string, name: string, mime: string, size: int, operator: int, expires: int} $payload */
        return $payload;
    }

    /**
     * The headers the browser sends with the PUT: the signed ones except `Host` (the browser sets it), plus the
     * file's Content-Type so the object is stored with it.
     *
     * @param  array<string, mixed>  $signed
     * @return array<string, string>
     */
    private function browserHeaders(array $signed, string $mime): array
    {
        $headers = [];

        foreach ($signed as $name => $value) {
            if (strcasecmp($name, 'host') === 0) {
                continue;
            }

            $headers[$name] = is_array($value) ? implode(', ', array_map(strval(...), $value)) : (string) $value;
        }

        $headers['Content-Type'] = $mime;

        return $headers;
    }

    /**
     * A file name safe as an object key: the slug of the base name and the lower-case extension.
     */
    private function safeName(string $filename): string
    {
        $basename = pathinfo(str_replace('\\', '/', $filename), PATHINFO_BASENAME);
        $extension = mb_strtolower(Str::slug(pathinfo($basename, PATHINFO_EXTENSION), ''));
        $stem = Str::limit(Str::slug(pathinfo($basename, PATHINFO_FILENAME)), 100, '') ?: 'file';

        return $extension === '' ? $stem : $stem.'.'.Str::limit($extension, 16, '');
    }

    /**
     * The name of the uploads disk.
     */
    private function disk(): string
    {
        $disk = $this->configRepository
            ->get('uploads.disk', 'bucket');

        return is_string($disk) ? $disk : 'bucket';
    }

    /**
     * The prefix of the temporary objects, without slashes around it.
     */
    private function tmpPrefix(): string
    {
        $prefix = $this->configRepository
            ->get('uploads.tmp_prefix', 'tmp/uploads');

        return trim(is_string($prefix) ? $prefix : 'tmp/uploads', '/');
    }

    /**
     * A translated message as a string.
     */
    private function translate(string $key): string
    {
        $message = $this->translator
            ->get($key);

        return is_string($message) ? $message : $key;
    }
}
