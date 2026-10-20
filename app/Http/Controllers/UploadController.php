<?php

namespace App\Http\Controllers;

use App\Actions\StoreImages;
use App\Actions\StoreImagesAsGroup;
use App\Http\Requests\StoreImageRequest;

class UploadController extends Controller
{
    public function storeImages(
        StoreImageRequest $request,
        StoreImages $storeImages,
        StoreImagesAsGroup $storeImagesAsGroup
    ): \Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response
    {
        if ($request->save_as_group) {
            $storeImagesAsGroup->exec($request->file('images'));
        } else {
            $storeImages->exec($request->file('images'));
        }

        return response(status: 201);
    }
}
