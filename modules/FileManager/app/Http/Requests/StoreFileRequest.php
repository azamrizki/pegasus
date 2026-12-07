<?php

namespace Modules\FileManager\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Modules\FileManager\Rules\EntryNameRule;
use Modules\FileManager\Rules\StoragePathRule;
use Modules\FileManager\Support\StoragePath;

/**
 * One or more uploads into a directory. Files keep their original names, so those are
 * validated like any other entry name.
 */
class StoreFileRequest extends FormRequest
{
    /** Largest accepted upload, in kilobytes (50 MB). */
    public const MAX_FILE_KB = 51200;

    /**
     * Route middleware already checks `file-manager.create`.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'path' => ['nullable', 'string', new StoragePathRule(allowRoot: true)],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'max:'.self::MAX_FILE_KB, new EntryNameRule],
        ];
    }

    /**
     * The validated target directory.
     */
    public function directory(): StoragePath
    {
        return StoragePath::directory($this->string('path')->toString());
    }

    /**
     * The uploaded files.
     *
     * @return list<UploadedFile>
     */
    public function uploads(): array
    {
        $files = $this->file('files');

        return is_array($files) ? array_values($files) : [];
    }
}
