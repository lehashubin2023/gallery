<?php

namespace App\Http\Controllers;

use App\Actions\DeleteImage;
use App\Models\Image;
use Illuminate\Http\Response;

class ImageController extends Controller
{
    public function delete(Image $image, DeleteImage $deleteImage): Response
    {
        $deleteImage->exec($image);

        return response(status: 201);
    }
}
