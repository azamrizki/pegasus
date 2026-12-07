<?php

namespace Modules\FileManager\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\FileManager\Rules\EntryNameRule;
use Modules\FileManager\Rules\StoragePathRule;
use Modules\FileManager\Support\StoragePath;

/**
 * A new name for a file or folder, kept in the same directory.
 */
class RenameEntryRequest extends FormRequest
{
    /**
     * Route middleware already checks `file-manager.update`.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Surrounding blanks are never part of a name.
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
            'path' => ['required', 'string', new StoragePathRule],
            'type' => ['required', 'string', 'in:file,folder'],
            'name' => ['required', 'string', 'max:'.StoragePath::MAX_SEGMENT_LENGTH, new EntryNameRule],
        ];
    }

    /**
     * The validated entry to rename.
     */
    public function entry(): StoragePath
    {
        return StoragePath::entry($this->string('path')->toString());
    }

    /**
     * Whether the entry is a file or a folder.
     *
     * @return 'file'|'folder'
     */
    public function type(): string
    {
        return $this->string('type')->toString() === 'folder' ? 'folder' : 'file';
    }

    /**
     * The validated new name.
     */
    public function name(): string
    {
        return $this->string('name')->toString();
    }
}
