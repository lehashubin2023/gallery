<?php

namespace App\Actions;

use App\DTOs\CreatePinDTO;
use App\Models\Pin;
use Illuminate\Support\Facades\DB;

class CreatePin
{
    public function exec(CreatePinDTO $createPinDto): ?Pin
    {
        $pin = null;

        DB::transaction(function () use ($createPinDto) {
            $pin = Pin::create($createPinDto->toArray());
            $pin->tags()->sync($createPinDto->tags);
        }, 2);

        return $pin;
    }
}
