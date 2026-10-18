<?php

namespace App\Actions;

use App\Models\Image;
use Illuminate\Support\Facades\Storage;

class CopyImageToReserveStorage
{
    public function __invoke(Image $image)
    {
        Storage::disk('public')->copyToDisk('windows', $image->full_path);

        $image->update([
            'is_copied_to_reserve_storage' => true
        ]);
    }
}
