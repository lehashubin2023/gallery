<?php

namespace App\Actions;

use App\Models\Image;

class GetIndexImages
{
    public function exec(array $filters, int $limit = 12)
    {
        $direction = $filters['sort_by'] ?? 'desc';

        return Image::with('tags')
            ->where('is_main', true)
            ->where('is_minified', true)
            ->when($filters['search_query'] ?? null, fn ($q) => $q->whereIn('id', Image::search($filters['search_query'])->keys()))
            ->when($filters['tags'] ?? [], fn ($q) => $q->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $filters['tags'])))
            ->when($filters['last'] ?? null, fn ($q) => $q->where('id', $direction === 'asc' ? '>' : '<', $filters['last']))
            ->orderBy('id', $direction)
            ->limit($limit)
            ->get();
    }
}
