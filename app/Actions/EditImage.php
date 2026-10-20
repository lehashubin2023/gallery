<?php

namespace App\Actions;

use App\Models\Image;
use Illuminate\Support\Facades\DB;

class EditImage
{
    public function exec(Image $image, ?string $description, ?array $tagIds)
    {
        DB::transaction(function() use ($image, $description, $tagIds) {
            $image->update([
                'description' => $description
            ]);
            $image->tags()->sync($tagIds ?? []);
        }, 2);
    }
}
