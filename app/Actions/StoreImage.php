<?php

namespace App\Actions;

use App\Jobs\CopyImageToReserveStorage;
use App\Jobs\MinifyImage;
use App\Models\Image;
use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StoreImage
{
    public function exec(UploadedFile $uploadedImage, Pin $pin, int $position = 1): Image
    {
        $name = $uploadedImage->store(options: 'public');

        if ($name === false) {
            throw new \RuntimeException('Unable to store uploaded image.');
        }

        try {
            $image = $pin->images()->create([
                'name' => $name,
                'position' => $position,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($name);

            throw $exception;
        }

        Bus::chain([
            new MinifyImage($image->id),
            new CopyImageToReserveStorage($image->id),
        ])->dispatch();

        return $image;
    }
}
