<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;

/**
 * Saves an operator's attributes, leaving its roles and direct permissions as they are.
 */
final class UpdateOperatorAttributes
{
    /**
     * Fill and save the attributes.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(Operator $operator, array $attributes): Operator
    {
        $operator->fill($attributes)->save();

        return $operator;
    }
}
