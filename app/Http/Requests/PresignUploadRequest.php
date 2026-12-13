<?php

namespace App\Http\Requests;

use App\Services\UploadService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The file the browser is about to upload directly to the bucket: its name, MIME type and size in bytes.
 */
class PresignUploadRequest extends FormRequest
{
    /**
     * Any signed-in operator may upload; the form the token ends up in decides what it accepts.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request. The size limit answers in kilobytes, like the form.
     *
     * @return array<string, ValidationRule|Closure|array<mixed>|string>
     */
    public function rules(UploadService $uploadService): array
    {
        $maxSizeKb = $uploadService
            ->maxSizeKb();

        return [
            'filename' => ['required', 'string', 'max:255'],
            'mime' => ['required', 'string', 'max:255', 'regex:/^[\w.+-]+\/[\w.+-]+$/'],
            'size' => ['required', 'integer', 'min:1', function (string $attribute, mixed $value, Closure $fail) use ($maxSizeKb): void {
                if (is_numeric($value) && (int) $value > $maxSizeKb * 1024) {
                    $fail('messages.upload.tooLarge')->translate(['max' => (string) $maxSizeKb]);
                }
            }],
        ];
    }

    /**
     * The original file name.
     */
    public function filename(): string
    {
        return $this->string('filename')->toString();
    }

    /**
     * The MIME type the browser reported.
     */
    public function mime(): string
    {
        return $this->string('mime')->toString();
    }

    /**
     * The size in bytes.
     */
    public function size(): int
    {
        return $this->integer('size');
    }
}
