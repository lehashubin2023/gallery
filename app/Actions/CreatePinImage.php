<?php

namespace App\Actions;

use App\Models\Image;
use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreatePinImage
{
    public function exec(UploadedFile $uploadedImage, Pin $pin, int $position = 1): Image
    {
        return DB::transaction(function() use($uploadedImage, $pin, $position) {
            $name = $uploadedImage->store(options: 'public');

            if ($name === false) {
                throw new \RuntimeException('Unable to store uploaded image.');
            }

            DB::afterRollBack(fn () => Storage::disk('public')->delete($name));

            return $pin->images()->create([
                'name' => $name,
                'position' => $position,
            ]);
        });
    }
}
