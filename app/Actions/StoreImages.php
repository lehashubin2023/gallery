<?php

namespace App\Actions;

use App\Actions\StoreImage;

class StoreImages
{
    public function __construct(private StoreImage $storeImage)
    {}

    public function exec(array $uploadedImages)
    {
        foreach ($uploadedImages as $image) {
            $this->storeImage->exec($image, true);
        }
    }
}
