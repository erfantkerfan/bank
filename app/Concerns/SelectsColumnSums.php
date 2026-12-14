<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait SelectsColumnSums
{
    public function scopeSelectColumnSum(Builder $rows, string $column, ?string $alias = null): Builder
    {
        // A table-less subquery sums the outer group's column. The outer query owns the filters and grouping.
        $sum = $rows->getQuery()->newQuery();
        $sum->aggregate = ['function' => 'sum', 'columns' => [$rows->qualifyColumn($column)]];

        return $rows->selectSub($sum, $alias ?? $column);
    }
}
