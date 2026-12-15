<?php

namespace App\Actions;

use App\DTOs\EditPinDTO;
use App\Models\Pin;
use Illuminate\Support\Facades\DB;

class EditPin
{
    /**
     * Update the pin attributes and replace its tag assignments.
     */
    public function exec(Pin $pin, EditPinDTO $editPinDto): void
    {
        DB::transaction(function () use ($pin, $editPinDto) {
            $pin->update($editPinDto->toArray());
            $pin->tags()->sync($editPinDto->tags->ids);
        });
    }
}
