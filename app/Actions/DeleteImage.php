<?php

namespace App\Actions;

use App\Models\Image;
use Illuminate\Support\Facades\Storage;

class DeleteImage
{
    /**
     * Delete the image, or the whole group if the image is grouped
     */
    public function exec(Image $image)
    {
        $images = isset($image->group)
            ? Image::where('group', $image->group)->get()
            : collect([$image]);

        foreach ($images as $item) {
            if ($item->delete()) {
                Storage::disk('public')->delete($item->name);
                Storage::disk('public')->delete(Image::MINIFIED_DIR.'/'.$item->minified_name);
                Storage::disk('windows')->delete($item->name);
            }
        }
    }
}
