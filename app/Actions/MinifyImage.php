<?php

namespace App\Actions;

use App\Models\Image;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Format;
use Intervention\Image\Interfaces\ImageManagerInterface;

class MinifyImage
{
    public function __construct(private ImageManagerInterface $imageManager) {}

    public function exec(Image $image): void
    {
        Storage::disk('public')->makeDirectory(Image::MINIFIED_DIR);
        $processImage = $this->imageManager->decodePath($image->full_path);
        $processImage->encodeUsingFormat(Format::WEBP, quality: 50)
            ->save($image->full_minified_path);

        $image->update([
            'is_minified' => true,
        ]);
    }
}
