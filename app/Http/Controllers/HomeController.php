<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexRequest;
use App\Models\Image;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index(IndexRequest $request)
    {
        $images = Image::when($request?->last ?? false, fn($q) => $q->where('id', '>', $request->last))
            ->when($request?->tags ?? false, fn($q) => $q->whereHas('tags', fn($q) => $q->whereIn('tags.id', $request->tags)))
            ->orderBy('created_at', $request?->order_by ?? 'ASC')
            ->limit(40)
            ->get();

            // TODO: add resource, search
        return Inertia::response([
            'images' => $images,
            'last' => $images->last()->pluck('id')
        ]);
    }

    public function getImages(IndexRequest $request)
    {

    }
}
