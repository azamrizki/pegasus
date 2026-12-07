<?php

namespace Modules\FileManager\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\FileManager\Rules\EntryNameRule;
use Modules\FileManager\Rules\StoragePathRule;
use Modules\FileManager\Support\StoragePath;

/**
 * A new folder inside a directory.
 */
class StoreFolderRequest extends FormRequest
{
    /**
     * Route middleware already checks `file-manager.create`.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Surrounding blanks are never part of a folder name.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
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
            'name' => ['required', 'string', 'max:'.StoragePath::MAX_SEGMENT_LENGTH, new EntryNameRule],
        ];
    }

    /**
     * The validated parent directory.
     */
    public function directory(): StoragePath
    {
        return StoragePath::directory($this->string('path')->toString());
    }

    /**
     * The validated folder name.
     */
    public function name(): string
    {
        return $this->string('name')->toString();
    }
}
