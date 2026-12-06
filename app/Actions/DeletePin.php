<?php

namespace App\Actions;

use App\Jobs\DeleteImageFiles;
use App\Models\Pin;
use Illuminate\Support\Facades\DB;

class DeletePin
{
    public function exec(Pin $pin): void
    {
        DB::transaction(function () use ($pin) {
            $pin = Pin::query()->lockForUpdate()->findOrFail($pin->id);
            $files = $pin->images->map(fn ($image) => [
                'name' => $image->name,
                'minified_name' => $image->minified_name,
            ])->all();

            $pin->images()->delete();
            $pin->delete();

            DeleteImageFiles::dispatch($files)->afterCommit();
        });
    }
}
