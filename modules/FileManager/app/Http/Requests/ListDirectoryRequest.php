<?php

namespace Modules\FileManager\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\FileManager\Rules\StoragePathRule;
use Modules\FileManager\Support\StoragePath;

/**
 * The directory to list; an empty or missing `path` is the disk root.
 */
class ListDirectoryRequest extends FormRequest
{
    /**
     * Route middleware already checks `file-manager.read`.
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
        ];
    }

    /**
     * The validated directory.
     */
    public function directory(): StoragePath
    {
        return StoragePath::directory($this->string('path')->toString());
    }
}
