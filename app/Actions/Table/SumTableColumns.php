<?php

namespace App\Actions\Table;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Grammar;
use InvalidArgumentException;

/**
 * Sums numeric columns over every row a DataTable query matches.
 */
final class SumTableColumns
{
    /**
     * The sum of each column over the query's rows, in one aggregate query without order, paging or
     * the query's own selected columns. Columns are qualified with the model's table; an empty result
     * sums to 0. Meant for ungrouped queries. The given builder is not modified.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns  Column names of the model's own table.
     * @return array<string, int|float>
     *
     * @throws InvalidArgumentException when a column is not a plain identifier.
     */
    public function handle(Builder $query, array $columns): array
    {
        if ($columns === []) {
            return [];
        }

        $table = $query->getModel()->getTable();
        $base = $query->clone()->reorder()->toBase()->cloneWithout(['columns', 'limit', 'offset'])->cloneWithoutBindings(['select']);
        $aggregates = [];

        foreach ($columns as $index => $column) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column) !== 1) {
                throw new InvalidArgumentException("Invalid column name [{$column}].");
            }

            $aggregates[] = $this->sum("{$table}.{$column}", "sum_{$index}");
        }

        $row = (array) $base->select($aggregates)->first();
        $totals = [];

        foreach ($columns as $index => $column) {
            $totals[$column] = $this->number($row["sum_{$index}"] ?? null);
        }

        return $totals;
    }

    /**
     * `SUM(column) AS alias`, both identifiers quoted by the connection's grammar.
     */
    private function sum(string $column, string $alias): Expression
    {
        return new readonly class($column, $alias) implements Expression
        {
            public function __construct(
                private string $column,
                private string $alias,
            ) {}

            /**
             * The compiled select expression.
             */
            public function getValue(Grammar $grammar): string
            {
                return 'SUM('.$grammar->wrap($this->column).') AS '.$grammar->wrap($this->alias);
            }
        };
    }

    /**
     * An aggregate value as a number: drivers return integers, floats or numeric strings, and null
     * for an empty set.
     */
    private function number(mixed $value): int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_string($value) && is_numeric($value)) {
            return $value + 0;
        }

        return 0;
    }
}
