<?php

namespace Modules\FileManager\Services;

use App\Services\ActivityLogService;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use League\Flysystem\FilesystemException;
use Modules\FileManager\Actions\DeleteEntries;
use Modules\FileManager\Actions\EntryExists;
use Modules\FileManager\Actions\ListDirectory;
use Modules\FileManager\Actions\MakeDirectory;
use Modules\FileManager\Actions\OpenReadStream;
use Modules\FileManager\Actions\RenameEntry;
use Modules\FileManager\Actions\StoreUpload;
use Modules\FileManager\Actions\TemporaryFileUrl;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mime\MimeTypes;

/**
 * The file manager's use cases on the `bucket` disk: browse, upload, create folders, rename,
 * delete, download and the public `/assets/{path}` proxy.
 *
 * Every path reaching this service is a {@see StoragePath}, already confined to the disk root.
 * Writes are audited through {@see ActivityLogService} with the paths in the log context, since
 * files have no model to be the subject.
 *
 * @phpstan-type Entry array{path: StoragePath, type: 'file'|'folder'}
 * @phpstan-type FolderItem array{name: string, path: string}
 * @phpstan-type FileItem array{name: string, path: string, size: int|null, extension: string, last_modified: string|null, url: string}
 */
final readonly class FileManagerService
{
    /** Lifetime of the signed URLs handed out with a listing (thumbnails, previews). */
    public const LIST_URL_MINUTES = 60;

    /** Lifetime of the signed URL a download redirects to. */
    public const DOWNLOAD_URL_MINUTES = 5;

    /**
     * MIME types the proxy lets the browser render inline; anything else (HTML, SVG, XML,
     * scripts, ...) is sent as an attachment so an uploaded page never runs on this origin.
     */
    private const INLINE_MIME_PREFIXES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/avif', 'image/bmp', 'video/', 'audio/', 'application/pdf', 'text/plain'];

    public function __construct(
        private ListDirectory $listDirectory,
        private StoreUpload $storeUpload,
        private MakeDirectory $makeDirectory,
        private EntryExists $entryExists,
        private RenameEntry $renameEntry,
        private DeleteEntries $deleteEntries,
        private TemporaryFileUrl $temporaryFileUrl,
        private OpenReadStream $openReadStream,
        private ActivityLogService $activityLogService,
        private Translator $translator,
        #[Config('app.timezone')] private string $timezone,
    ) {}

    /**
     * One directory level: its breadcrumb, then folders and files sorted naturally by name.
     *
     * @return array{path: string, breadcrumb: list<array{name: string, path: string}>, folders: list<FolderItem>, files: list<FileItem>}
     */
    public function list(StoragePath $directory): array
    {
        $listing = $this->listDirectory
            ->handle($directory, now()->addMinutes(self::LIST_URL_MINUTES));

        $files = array_map(fn (array $file): array => [
            'name' => $file['name'],
            'path' => $file['path'],
            'size' => $file['size'],
            'extension' => mb_strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)),
            'last_modified' => $file['last_modified'] === null
                ? null
                : CarbonImmutable::createFromTimestamp($file['last_modified'], $this->timezone)->format('Y-m-d H:i:s'),
            'url' => $file['url'],
        ], $listing['files']);

        return [
            'path' => $directory->value,
            'breadcrumb' => $directory->breadcrumb(),
            'folders' => $this->sortByName($listing['folders']),
            'files' => $this->sortByName($files),
        ];
    }

    /**
     * Store uploads in `$directory` under their original names, replacing files of the same name.
     *
     * @param  list<UploadedFile>  $files
     * @return list<string> The stored paths.
     *
     * @throws ValidationException When a name is unusable or the disk refuses a write.
     */
    public function upload(StoragePath $directory, array $files): array
    {
        $stored = [];

        foreach ($files as $file) {
            $target = $this->childOrFail($directory, $file->getClientOriginalName(), 'files');

            $isStored = $this->storeUpload
                ->handle($file, $target);

            if (! $isStored) {
                throw ValidationException::withMessages(['files' => $this->translate('messages.fileManager.validation.failed')]);
            }

            $stored[] = $target->value;
        }

        $this->audit('created', ['action' => 'upload', 'paths' => $stored]);

        return $stored;
    }

    /**
     * Create the folder `$name` inside `$directory`.
     *
     * @throws ValidationException When the name is taken or the disk refuses the write.
     */
    public function makeDirectory(StoragePath $directory, string $name): StoragePath
    {
        $folder = $this->childOrFail($directory, $name, 'name');

        $exists = $this->entryExists
            ->handle($folder);

        if ($exists) {
            throw ValidationException::withMessages(['name' => $this->translate('messages.fileManager.validation.exists')]);
        }

        $isCreated = $this->makeDirectory
            ->handle($folder);

        if (! $isCreated) {
            throw ValidationException::withMessages(['name' => $this->translate('messages.fileManager.validation.failed')]);
        }

        $this->audit('created', ['action' => 'folder', 'path' => $folder->value]);

        return $folder;
    }

    /**
     * Give a file or folder a new name in the same directory. Renaming to the current name
     * changes nothing.
     *
     * @param  'file'|'folder'  $type
     *
     * @throws ValidationException When the name is taken or the disk refuses the move.
     */
    public function rename(StoragePath $path, string $type, string $name): StoragePath
    {
        $target = $this->childOrFail($path->parent(), $name, 'name');

        if ($target->value === $path->value) {
            return $target;
        }

        $exists = $this->entryExists
            ->handle($target);

        if ($exists) {
            throw ValidationException::withMessages(['name' => $this->translate('messages.fileManager.validation.exists')]);
        }

        try {
            $this->renameEntry
                ->handle($path, $target, $type);
        } catch (FilesystemException) {
            throw ValidationException::withMessages(['name' => $this->translate('messages.fileManager.validation.failed')]);
        }

        $this->audit('updated', ['action' => 'rename', 'type' => $type, 'from' => $path->value, 'to' => $target->value]);

        return $target;
    }

    /**
     * Delete the selected files, and the selected folders with everything inside them.
     *
     * @param  list<Entry>  $entries
     * @return int How many entries the disk reported as deleted.
     */
    public function delete(array $entries): int
    {
        $deleted = $this->deleteEntries
            ->handle($entries);

        if ($deleted !== []) {
            $this->audit('deleted', ['action' => 'delete', 'paths' => $deleted]);
        }

        return count($deleted);
    }

    /**
     * A short-lived signed URL that downloads the file.
     */
    public function downloadUrl(StoragePath $file): string
    {
        return $this->temporaryFileUrl
            ->handle($file, now()->addMinutes(self::DOWNLOAD_URL_MINUTES));
    }

    /**
     * Stream an object through this app's own domain. The MIME type is guessed from the
     * extension because the CDN in front of the bucket refuses HEAD requests. Only passive
     * types render inline; the rest is forced to download, and nothing is MIME-sniffed.
     *
     * @throws NotFoundHttpException When the object cannot be read.
     */
    public function stream(StoragePath $file): StreamedResponse
    {
        $stream = $this->openReadStream
            ->handle($file);

        if ($stream === null) {
            throw new NotFoundHttpException;
        }

        $extension = mb_strtolower(pathinfo($file->name(), PATHINFO_EXTENSION));
        $mime = MimeTypes::getDefault()->getMimeTypes($extension)[0] ?? 'application/octet-stream';
        $inline = array_any(self::INLINE_MIME_PREFIXES, fn (string $prefix): bool => str_starts_with($mime, $prefix));

        return new StreamedResponse(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment')."; filename*=UTF-8''".rawurlencode($file->name()),
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * The entry `$name` inside `$directory`, or a validation error on `$field`.
     *
     * @throws ValidationException
     */
    private function childOrFail(StoragePath $directory, string $name, string $field): StoragePath
    {
        try {
            return $directory->child($name);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([$field => $this->translate('messages.fileManager.validation.name')]);
        }
    }

    /**
     * Natural, case-insensitive order by name.
     *
     * @template T of array{name: string}
     *
     * @param  list<T>  $items
     * @return list<T>
     */
    private function sortByName(array $items): array
    {
        usort($items, fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return $items;
    }

    /**
     * Write an audit row for a change on the disk.
     *
     * @param  array<string, mixed>  $context
     */
    private function audit(string $event, array $context): void
    {
        $this->activityLogService
            ->log($event, null, null, null, ['module' => 'file-manager', 'disk' => FileManagerDisk::NAME, ...$context]);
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
