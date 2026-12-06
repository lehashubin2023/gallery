<?php

namespace App\Http\Controllers;

use App\Actions\StoreImages;
use App\DTOs\CreatePinDTO;
use App\Http\Requests\StoreImageRequest;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

class UploadController extends Controller
{
    public function storeImages(
        StoreImageRequest $request,
        StoreImages $storeImages
    ): ResponseFactory|Response {
        /** @var non-empty-array<int, UploadedFile> $images */
        $images = $request->file('images');

        $storeImages->exec($images, CreatePinDTO::fromArray($request->toArray()));

        return response(status: 201);
    }
}
