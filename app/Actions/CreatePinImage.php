<?php

namespace App\Actions;

use App\DTOs\NewPinImageDTO;
use App\Models\Image;
use App\Models\Pin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreatePinImage
{
    /**
     * Store the original file and schedule its removal if the transaction rolls back.
     *
     * @throws \RuntimeException If the public disk cannot store the upload.
     */
    public function exec(Pin $pin, NewPinImageDTO $image): Image
    {
        return DB::transaction(function () use ($pin, $image) {
            $name = $image->file->store(options: 'public');

            if ($name === false) {
                throw new \RuntimeException('Unable to store uploaded image.');
            }

            DB::afterRollBack(fn () => Storage::disk('public')->delete($name));

            return $pin->images()->create([
                'name' => $name,
                'position' => $image->position,
            ]);
        });
    }
}
