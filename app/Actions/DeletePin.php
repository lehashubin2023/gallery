<?php

namespace App\Actions;

use App\Jobs\DeleteImageFiles;
use App\Models\Pin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeletePin
{
    /**
     * Delete the pin and its image records, then remove the files from the public disk.
     */
    public function exec(Pin $pin): void
    {
        DB::transaction(function () use ($pin) {
            $names = $pin->images()
                ->pluck('name')
                ->all();

            $pin->images()
                ->delete();
            $pin->delete();

            DB::afterCommit(fn () => Storage::disk('public')->delete($names));
        });
    }
}
