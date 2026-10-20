<?php

namespace App\Actions;

use App\Models\Image;

class EditImage
{
    public function exec(Image $image, ?string $description, ?array $tagIds)
    {
        $image->update([
            'description' => $description
        ]);
        $image->tags()->sync($tagIds ?? []);
    }
}
