<?php

namespace Modules\FileManager\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\FileManager\Rules\StoragePathRule;
use Modules\FileManager\Support\StoragePath;

/**
 * The files and folders selected for deletion.
 */
class DeleteEntriesRequest extends FormRequest
{
    /** Most entries one request may delete. */
    public const MAX_ENTRIES = 500;

    /**
     * Route middleware already checks `file-manager.delete`.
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
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ENTRIES],
            'items.*' => ['required', 'array:path,type'],
            'items.*.path' => ['required', 'string', 'distinct', new StoragePathRule],
            'items.*.type' => ['required', 'string', 'in:file,folder'],
        ];
    }

    /**
     * The validated entries.
     *
     * @return list<array{path: StoragePath, type: 'file'|'folder'}>
     */
    public function entries(): array
    {
        $items = $this->validated('items');
        $entries = [];

        foreach (is_array($items) ? $items : [] as $item) {
            $entries[] = [
                'path' => StoragePath::entry(is_array($item) && is_string($item['path'] ?? null) ? $item['path'] : null),
                'type' => is_array($item) && ($item['type'] ?? null) === 'folder' ? 'folder' : 'file',
            ];
        }

        return $entries;
    }
}
