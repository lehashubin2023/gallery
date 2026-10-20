<?php

namespace App\Actions;

use App\Jobs\CopyImageToReserveStorage;
use App\Jobs\MinifyImage;
use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;

class StoreImage
{
    public function exec(UploadedFile $uploadedImage, bool $isMain, ?int $group = null)
    {
        $name = $uploadedImage->store(options: 'public');

        $image = Image::create([
            'name' => $name,
            'group' => $group,
            'is_main' => $isMain,
        ]);

        Bus::chain([
            new MinifyImage($image->id),
            new CopyImageToReserveStorage($image->id),
            // AI meta description dispatch
        ])->dispatch();
    }
}
