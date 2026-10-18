<?php

namespace App\Actions;

use App\Models\Image;
use Illuminate\Image\ImageManager;

class MinifyImage
{
    public function __construct(private ImageManager $imageManager)
    {}

    public function __invoke(Image $image)
    {
        $processImage = $this->imageManager->read($image->full_path);
        $minifiedImage = $processImage->toWebp(quality: 70);
        $minifiedImage->save($image->full_minified_path);

        $image->update([
            'is_minified' => true
        ]);
    }
}
