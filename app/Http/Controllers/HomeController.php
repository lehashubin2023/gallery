<?php

namespace App\Http\Controllers;

use App\Actions\GetPins;
use App\Http\Requests\IndexRequest;
use App\Http\Resources\PinListItemResource;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Inertia\Response;
use Spatie\RouteAttributes\Attributes\Get;

class HomeController extends Controller
{
    const PER_PAGE = 12;

    /**
     * Render the gallery with the first page of results, available tags and active filters.
     */
    #[Get('/', name: 'home')]
    public function index(IndexRequest $request, GetPins $getPins): Response
    {
        $filters = $request->validated();
        $pins = $getPins->exec($filters, self::PER_PAGE);

        return inertia('Home', [
            'pins' => PinListItemResource::collection($pins)->resolve(),
            'tags' => TagResource::collection(Tag::get())->resolve(),
            'filters' => $filters,
            'last' => $pins->last()?->id,
        ]);
    }

    /**
     * Return a page of matching pins and the last ID for the next request.
     */
    #[Get('/images', name: 'home.images')]
    public function getImages(IndexRequest $request, GetPins $getPins): \Illuminate\Http\Response
    {
        $pins = $getPins->exec($request->validated(), self::PER_PAGE);

        return response([
            'pins' => PinListItemResource::collection($pins)->resolve(),
            'last' => $pins->last()?->id,
        ]);
    }
}
