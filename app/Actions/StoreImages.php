<?php

namespace App\Actions;

use App\Actions\CreatePin;
use App\DTOs\CreatePinDTO;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class StoreImages
{
    public function __construct(private StoreImage $storeImage, private CreatePin $createPin) {}

    /** @param non-empty-array<int, UploadedFile> $uploadedImages */
    public function exec(array $uploadedImages, CreatePinDTO $createPinDto): void
    {
        DB::transaction(function() use ($uploadedImages, $createPinDto) {
            $pin = $this->createPin->exec($createPinDto);

            if (! $pin) throw new \RuntimeException('Pin didn`t created successfully');

            foreach (array_values($uploadedImages) as $index => $image) {
                $this->storeImage->exec($image, $pin, $index + 1);
            }
        }, 2);
    }
}
