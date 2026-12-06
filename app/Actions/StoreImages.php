<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;

class StoreImages
{
    public function __construct(private StoreImagesAsGroup $storeImagesAsGroup) {}

    /** @param array<int, UploadedFile> $uploadedImages */
    public function exec(array $uploadedImages): void
    {
        foreach ($uploadedImages as $image) {
            $this->storeImagesAsGroup->exec([$image]);
        }
    }
}
