<?php

namespace App\Actions;

use App\Actions\CreatePinImage;
use App\DTOs\CreatePinDTO;
use App\Models\Pin;
use Illuminate\Support\Facades\DB;

class CreatePin
{
    public function __construct(private CreatePinImage $createPinImage) 
    {}

    public function exec(CreatePinDTO $createPinDto, array $uploadedImages = []): Pin
    {
        return DB::transaction(function () use ($createPinDto, $uploadedImages) {
            $pin = Pin::create($createPinDto->toArray());
            $pin->tags()
                ->sync($createPinDto->tags);

            if (! empty($uploadedImages)) {
                $this->createImages($pin, $uploadedImages);
            }

            return $pin;
        });
    }

    private function createImages(Pin $pin, array $uploadedImages): void
    {
        foreach (array_values($uploadedImages) as $index => $image) {
            $this->createPinImage->exec($image, $pin, $index + 1);
        }
    }
}
