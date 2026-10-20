<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexRequest;
use App\Http\Resources\ListImage;
use App\Http\Resources\ListImageResource;
use App\Http\Resources\TagResource;
use App\Models\Image;
use App\Models\Tag;

class HomeController extends Controller
{
    public function index(IndexRequest $request)
    {
        // TODO: using search and key set paginate search($request?->search)
        $images = Image::when($request?->last ?? false, fn($q) => $q->where('id', '>', $request->last))
            ->when($request?->tags ?? false, fn($q) => $q->whereHas('tags', fn($q) => $q->whereIn('tags.id', $request->tags)))
            // ->when($request?->search ?? false, fn($q) => $q->search($request->search))
            ->where('is_main', true)
            ->orderBy('created_at', $request?->order_by ?? 'ASC')
            ->limit(40)
            ->get();
        $tags = Tag::get();

        return inertia('Welcome', [
            'images' => ListImageResource::collection($images),
            'tags' => TagResource::collection($tags),
            'last' => $images->last()?->id
        ]);
    }

    public function getImages(IndexRequest $request)
    {

    }
}
