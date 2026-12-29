<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Icd10Code extends Model
{
    protected $fillable = [
        'code',
        'name_en',
        'name_id',
        'category',
        'is_common',
    ];

    protected $casts = [
        'is_common' => 'boolean',
    ];

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $clean = trim($term);
        if ($clean === '') {
            return $query->orderByDesc('is_common')->orderBy('code');
        }

        $like = "%{$clean}%";
        $prefix = "{$clean}%";

        return $query
            ->where(function (Builder $sub) use ($like) {
                $sub->where('code', 'like', $like)
                    ->orWhere('name_id', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('category', 'like', $like);
            })
            ->orderByRaw('CASE WHEN code LIKE ? THEN 0 WHEN is_common = 1 THEN 1 ELSE 2 END', [$prefix])
            ->orderBy('code');
    }
}
