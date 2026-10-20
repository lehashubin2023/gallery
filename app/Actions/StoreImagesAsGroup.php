<?php

namespace App\Actions;

use App\Actions\StoreImage;
use App\Models\Image;

class StoreImagesAsGroup
{
    public function __construct(private StoreImage $storeImage)
    {}

    public function exec(array $uploadedImages)
    {
        $isMain = true;
        $group = Image::latest('group')->value('group') ?? 0;
        $group++;

        foreach ($uploadedImages as $image) {
            $this->storeImage->exec($image, $isMain, $group);
            $isMain = false;
        }
    }
}
