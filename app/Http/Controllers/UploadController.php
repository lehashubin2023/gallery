<?php

namespace App\Http\Controllers;

use App\Actions\StoreImages;
use App\DTOs\CreatePinDTO;
use App\Http\Requests\StoreImageRequest;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Spatie\RouteAttributes\Attributes\Post;

class UploadController extends Controller
{
    #[Post('/upload', name: 'upload')]
    public function store(StoreImageRequest $request, StoreImages $storeImages): Response 
    {
        /** @var non-empty-array<int, UploadedFile> $images */
        $images = $request->file('images');

        $storeImages->exec($images, CreatePinDTO::fromArray($request->toArray()));

        return response([], status: 201);
    }
}
