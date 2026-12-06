<?php

namespace App\Actions;

use App\Jobs\DeleteImageFiles;
use App\Models\Image;
use Illuminate\Support\Facades\DB;

class DeleteImage
{
    public function exec(Image $image): void
    {
        DB::transaction(function () use ($image) {
            $pin = $image->pin()->firstOrFail();
            $image->delete();
            $remaining = $pin->images;

            if ($remaining->isEmpty()) {
                $pin->delete();
            } else {
                foreach ($remaining as $index => $remainingImage) {
                    $remainingImage->update(['position' => $index + 1]);
                }
            }

            DeleteImageFiles::dispatch([$image->toArray()])->afterCommit();
        });
    }
}
