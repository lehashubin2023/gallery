<?php

namespace App\Actions;

use App\Models\Pin;
use Illuminate\Database\Eloquent\Collection;

class GetPins
{
    /**
     * Page by post date, using the ID to break ties on the same day.
     *
     * @param  array{sort_by?: 'asc'|'desc'|null, search_query?: string|null, tags?: array<int, int|string>|null, last?: int|string|null}  $filters
     * @return Collection<int, Pin>
     */
    public function exec(array $filters, int $limit = 12): Collection
    {
        $direction = $filters['sort_by'] ?? 'desc';
        $tags = array_unique($filters['tags'] ?? []);
        $last = $filters['last'] ?? null;
        $date = $last ? Pin::query()->whereKey($last)->toBase()->value('date') : null;

        return Pin::with('images')
            ->has('mainImage')
            ->when($filters['search_query'] ?? null, fn ($q, $search) => $q->whereIn('id', Pin::search($search)->keys()))
            ->when($tags, fn ($q) => $q->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $tags), '=', count($tags)))
            ->when($date, fn ($q) => $q->whereRowValues(['date', 'id'], $direction === 'asc' ? '>' : '<', [$date, $last]))
            ->orderBy('date', $direction)
            ->orderBy('id', $direction)
            ->limit($limit)
            ->get();
    }
}
