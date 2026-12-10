<?php

namespace App\Actions;

use App\Jobs\CopyImageToReserveStorage;
use App\Jobs\DeleteImageFiles;
use App\Jobs\MinifyImage;
use App\Models\Image;
use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

class StoreImage
{
    public function exec(UploadedFile $uploadedImage, Pin $pin, int $position = 1): Image
    {
        $name = $uploadedImage->store(options: 'public');

        if ($name === false) {
            throw new \RuntimeException('Unable to store uploaded image.');
        }

        $image = new Image([
            'name' => $name,
            'position' => $position,
        ]);
        // TODO: Review — DeleteImageFiles expects a list of image file descriptors.
        DB::afterRollBack(fn () => DeleteImageFiles::dispatchSync([
            ['name' => $name, 'minified_name' => $image->minified_name],
        ]));
        $pin->images()->save($image);

        Bus::chain([
            new MinifyImage($image->id),
            new CopyImageToReserveStorage($image->id),
        ])->dispatch();

        return $image;
    }
}
