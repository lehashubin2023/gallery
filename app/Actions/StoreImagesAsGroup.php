<?php

namespace App\Actions;

use App\Models\Pin;
use Illuminate\Http\UploadedFile;

class StoreImagesAsGroup
{
    public function __construct(private StoreImage $storeImage) {}

    /** @param non-empty-array<int, UploadedFile> $uploadedImages */
    public function exec(array $uploadedImages): Pin
    {
        foreach (array_values($uploadedImages) as $index => $image) {
            $this->storeImage->exec($image, $pin, $index + 1);
        }
    }
}
