<?php

namespace App\Http\Controllers;

use App\Actions\GetIndexImages;
use App\Http\Requests\IndexRequest;
use App\Http\Resources\ImageIndexResource;
use App\Http\Resources\TagResource;
use App\Models\Tag;

class HomeController extends Controller
{
    const PER_PAGE = 12;

    public function index(IndexRequest $request, GetIndexImages $getIndexImages)
    {
        $filters = $request->validated();
        $images = $getIndexImages->exec($filters, self::PER_PAGE);

        return inertia('Welcome', [
            'images' => ImageIndexResource::collection($images)->resolve(),
            'tags' => TagResource::collection(Tag::get())->resolve(),
            'last' => $images->last()?->id,
            'selected_tags' => $filters['tags'] ?? [],
            'search_query' => $filters['search_query'] ?? '',
            'sort_by' => $filters['sort_by'] ?? 'desc',
        ]);
    }

    public function getNext(IndexRequest $request, GetIndexImages $getIndexImages)
    {
        $images = $getIndexImages->exec($request->validated(), self::PER_PAGE);

        return response([
            'images' => ImageIndexResource::collection($images)->resolve(),
            'last' => $images->last()?->id,
        ]);
    }
}
