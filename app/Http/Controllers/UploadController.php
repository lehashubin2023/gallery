<?php

namespace App\Http\Controllers;

use App\Actions\StoreImages;
use App\Actions\StoreImagesAsGroup;
use App\Http\Requests\StoreImageRequest;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

class UploadController extends Controller
{
    public function storeImages(
        StoreImageRequest $request,
        StoreImages $storeImages,
        StoreImagesAsGroup $storeImagesAsGroup
    ): ResponseFactory|Response {
        /** @var non-empty-array<int, UploadedFile> $images */
        $images = $request->file('images');

        if ($request->save_as_group) {
            $storeImagesAsGroup->exec($images);
        } else {
            $storeImages->exec($images);
        }

        return response(status: 201);
    }
}
