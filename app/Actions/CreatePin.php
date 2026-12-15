<?php

namespace App\Actions;

use App\DTOs\CreatePinDTO;
use App\Models\Pin;
use Illuminate\Support\Facades\DB;

class CreatePin
{
    public function __construct(private CreatePinImage $createPinImage) {}

    /**
     * Create a pin with its tags and images in the submitted order.
     */
    public function exec(CreatePinDTO $createPinDto): Pin
    {
        return DB::transaction(function () use ($createPinDto) {
            $pin = Pin::create($createPinDto->toArray());
            $pin->tags()->sync($createPinDto->tags->ids);

            $this->createImages($pin, $createPinDto);

            return $pin;
        });
    }

    /**
     * Store each upload at the one-based position assigned by the pin DTO.
     */
    public function createImages(Pin $pin, CreatePinDTO $createPinDto): void
    {
        foreach ($createPinDto->images as $image) {
            $this->createPinImage->exec($pin, $image);
        }
    }
}
