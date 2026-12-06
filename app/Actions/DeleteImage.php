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
            $pin = $image->pin()->lockForUpdate()->firstOrFail();
            $files = [['name' => $image->name, 'minified_name' => $image->minified_name]];
            $image->delete();
            $remaining = $pin->images()->get();

            if ($remaining->isEmpty()) {
                $pin->delete();
            } else {
                foreach ($remaining as $index => $remainingImage) {
                    $remainingImage->update(['position' => $index + 1]);
                }
            }

            DeleteImageFiles::dispatch($files)->afterCommit();
        });
    }
}
