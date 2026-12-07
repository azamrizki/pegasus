<?php

namespace Modules\Log\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Log\Services\LogViewerService;

/**
 * The query string of one log viewer page: the file, the byte offset to read back from, and the level and
 * search filters. The file name is only matched against the listed logs by LogViewerService, never used
 * as a path, so a traversal attempt simply finds nothing.
 */
class LogContentRequest extends FormRequest
{
    /**
     * The route's `can:log-viewer.read` middleware already gated the request.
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
            'file' => ['required', 'string', 'max:255'],
            'before' => ['nullable', 'integer', 'min:0'],
            'level' => ['nullable', 'string', 'in:'.implode(',', LogViewerService::LEVELS)],
            'search' => ['nullable', 'string', 'max:191'],
        ];
    }

    /**
     * The validated request, typed; an empty filter means "not filtered", no `before` means "from the end".
     *
     * @return array{file: string, before: int|null, level: string|null, search: string|null}
     */
    public function contentQuery(): array
    {
        return [
            'file' => $this->string('file')->toString(),
            'before' => $this->filled('before') ? $this->integer('before') : null,
            'level' => $this->filled('level') ? $this->string('level')->toString() : null,
            'search' => $this->filled('search') ? $this->string('search')->trim()->toString() : null,
        ];
    }
}
