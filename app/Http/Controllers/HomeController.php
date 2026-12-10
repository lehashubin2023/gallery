<?php

namespace App\Http\Controllers;

use App\Actions\GetIndexPins;
use App\Http\Requests\IndexRequest;
use App\Http\Resources\PinIndexResource;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Inertia\Response;

class HomeController extends Controller
{
    const PER_PAGE = 12;

    public function index(IndexRequest $request, GetIndexPins $getPins): Response
    {
        $filters = $request->validated();
        $pins = $getPins->exec($filters, self::PER_PAGE);

        return inertia('Welcome', [
            'pins' => PinIndexResource::collection($pins)->resolve(),
            'tags' => TagResource::collection(Tag::get())->resolve(),
            'filters' => $filters,
            // TODO: Review — use server limits in both upload and editing flows.
            'upload_limits' => [
                'max_images' => config('gallery.max_images_per_pin'),
                'max_file_size_kb' => config('gallery.max_image_size_kb'),
            ],
            'last' => $pins->last()?->id,
        ]);
    }

    public function getNext(IndexRequest $request, GetIndexPins $getPins): \Illuminate\Http\Response
    {
        $pins = $getPins->exec($request->validated(), self::PER_PAGE);

        return response([
            'pins' => PinIndexResource::collection($pins)->resolve(),
            'last' => $pins->last()?->id,
        ]);
    }
}
