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
            $pin->images()->delete();
            $pin->delete();

            DeleteImageFiles::dispatch($pin->images->toArray())->afterCommit();
        });
    }
}
