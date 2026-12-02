<?php

namespace App\Models;

/** "Contains" search for the wholesale lists; % and _ typed by the visitor are matched literally. */
trait WholesaleSearchable
{
    public function scopeSearchIn($query, string $term, array $columns)
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(function ($w) use ($columns, $pattern) {
            foreach ($columns as $col) {
                $w->orWhereRaw("{$col} like ? escape '!'", [$pattern]);
            }
        });
    }
}
