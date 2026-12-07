<?php

namespace Modules\FileManager\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\FileManager\Rules\StoragePathRule;
use Modules\FileManager\Support\StoragePath;

/**
 * The file to download.
 */
class DownloadFileRequest extends FormRequest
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
            'path' => ['required', 'string', new StoragePathRule],
        ];
    }

    /**
     * The validated file path.
     */
    public function filePath(): StoragePath
    {
        return StoragePath::entry($this->string('path')->toString());
    }
}
