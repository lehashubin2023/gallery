<?php

namespace App\Actions;

use App\Actions\StoreImage;
use App\Models\Image;

class StoreImagesAsGroup
{
    public function __construct(private StoreImage $storeImage)
    {}

    public function __invoke(array $uploadedImages)
    {
        $group = Image::latest('group')->value();

        foreach ($uploadedImages as $image) {
            $this->storeImage($image, $group);
        }
    }
}
