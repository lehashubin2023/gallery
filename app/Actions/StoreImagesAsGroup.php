<?php

namespace App\Actions;

use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StoreImagesAsGroup
{
    public function __construct(private StoreImage $storeImage) {}

    /** @param non-empty-array<int, UploadedFile> $uploadedImages */
    public function exec(array $uploadedImages): Pin
    {
        $storedImages = [];
        $committed = false;

        try {
            return DB::transaction(function () use ($uploadedImages, &$storedImages, &$committed) {
                // A failed job after commit must not remove already committed originals.
                DB::afterCommit(function () use (&$committed) {
                    $committed = true;
                });

                $pin = Pin::create(['date' => now()->toDateString()]);

                foreach (array_values($uploadedImages) as $index => $image) {
                    $storedImages[] = $this->storeImage->exec($image, $pin, $index + 1);
                }

                return $pin;
            });
        } catch (Throwable $exception) {
            if (! $committed) {
                foreach ($storedImages as $image) {
                    Storage::disk('public')->delete($image->name);
                }
            }

            throw $exception;
        }
    }
}
