<?php

namespace App\Actions;

use App\Models\Pin;
use Illuminate\Database\Eloquent\Collection;

class GetPins
{
    /**
     * Fetch a page of pins with covers and ordered images, using the last pin ID as the cursor.
     *
     * @param  array{sort_by?: 'asc'|'desc'|null, search_query?: string|null, tags?: array<int, int|string>|null, last?: int|string|null}  $filters
     * @return Collection<int, Pin>
     */
    public function exec(array $filters, int $limit = 12): Collection
    {
        $direction = $filters['sort_by'] ?? 'desc';

        return Pin::with('images')
            ->has('mainImage')
            ->when($filters['search_query'] ?? null, fn ($q, $search) => $q->whereIn('id', Pin::search($search)->keys()))
            ->when($filters['tags'] ?? null, fn ($q, $tags) => $q->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $tags)))
            ->when($filters['last'] ?? null, fn ($q, $last) => $q->where('id', $direction === 'asc' ? '>' : '<', $last))
            ->orderBy('id', $direction)
            ->limit($limit)
            ->get();
    }
}
