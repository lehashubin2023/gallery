<?php

namespace App\Actions;

use App\Models\Image;
use Intervention\Image\Format;
use Intervention\Image\Interfaces\ImageManagerInterface;

class MinifyImage
{
    public function __construct(private ImageManagerInterface $imageManager,)
    {}

    public function exec(Image $image)
    {
        $processImage = $this->imageManager->decodePath($image->full_path);
        $processImage->encodeUsingFormat(Format::WEBP, quality: 70)
            ->save($image->full_minified_path);

        $image->update([
            'is_minified' => true
        ]);
    }
}
