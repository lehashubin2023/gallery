<?php

namespace App\Http\Controllers;

use App\Models\Image;
use Illuminate\Support\Facades\Storage;
use Spatie\RouteAttributes\Attributes\Get;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageController extends Controller
{
    /**
     * Stream the original image without requiring a public storage symlink.
     */
    #[Get('/images/{image}', name: 'images.show')]
    public function show(Image $image): StreamedResponse
    {
        $disk = Storage::disk('public');
        abort_unless($disk->fileExists($image->name), 404);

        return $disk->response($image->name);
    }
}
