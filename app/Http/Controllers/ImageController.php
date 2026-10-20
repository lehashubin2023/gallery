<?php

namespace App\Http\Controllers;

use App\Actions\DeleteImage;
use App\Actions\EditImage;
use App\Http\Requests\Image\EditRequest;
use App\Models\Image;

class ImageController extends Controller
{
    public function get(Image $image)
    {
        // TODO: add resource
        return response($image);
    }

    public function edit(EditRequest $request, Image $image, EditImage $editImage)
    {
        $editImage->exec($image, $request->description, $request->tags);

        return response(status: 201);
    }

    public function delete(Image $image, DeleteImage $deleteImage)
    {
        $deleteImage->exec($image);

        return response(status: 201);
    }
}
