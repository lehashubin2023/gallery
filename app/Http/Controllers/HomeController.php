<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexRequest;
use App\Models\Image;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index(IndexRequest $request)
    {
        $validated = $request->validated();

        $images = Image::when($validated['last'] ?? null, fn($q) => $q->where('id', '>', $validated['last']))
            ->orderBy('created_at', $validated['order_by'] ?? 'ASC')
            ->limit(40)
            ->get();

            // TODO: add resource, tag, search
        return Inertia::response([
            'images' => $images,
            'last' => $images->last()->pluck('id')
        ]);
    }

    public function getImages(IndexRequest $request)
    {
        $validated = $request->validated();

        $images = Image::when($validated['last'] ?? null, fn($q) => $q->where('id', '>', $validated['last']))
            ->orderBy('created_at', $validated['order_by'] ?? 'ASC')
            ->limit(40)
            ->get();
    }
}
