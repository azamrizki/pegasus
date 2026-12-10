<?php

namespace App\Casts;

use App\Support\RichText;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent cast for a rich text column filled from the editor (EditorElement): the HTML is cleaned by
 * RichText::sanitize() whenever it is set, so the column only ever holds the editor's allow-list. null stays
 * null; an empty document is stored as ''.
 *
 * @implements CastsAttributes<string, string|null>
 */
class SanitizedHtml implements CastsAttributes
{
    /**
     * Return the stored HTML as it is: it was cleaned when it was set.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * Clean the HTML before it is stored; null stays null, an empty document becomes ''.
     *
     * @param  string|null  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return RichText::sanitize($value);
    }
}
