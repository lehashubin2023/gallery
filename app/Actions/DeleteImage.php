<?php

namespace App\Actions;

use App\Models\Image;
use Illuminate\Support\Facades\Storage;

class DeleteImage
{
    public function exec(Image $image)
    {
        $isDeleted = $image->delete();

        if ($isDeleted) {
            Storage::disk('public')->delete($image->full_path);
            Storage::disk('public')->delete($image->full_minified_path);
            Storage::disk('windows')->delete($image->full_path);
        }
    }
}
