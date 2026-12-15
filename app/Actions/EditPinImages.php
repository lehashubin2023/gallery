<?php

namespace App\Actions;

use App\Models\Image;
use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EditPinImages
{
    public function __construct(private CreatePinImage $createPinImage) {}

    /**
     * @param  list<array{id: int, position: int}>  $new
     * @param  list<array{id: int, position: int}>  $existing
     * @param  list<UploadedFile>  $uploads
     */
    public function exec(Pin $pin, array $new, array $existing, array $uploads): void
    {
        DB::transaction(function () use ($new, $existing, $uploads, $pin) {
            $this->removeImages(
                $pin->images()
                    ->whereNotIn('id', array_column($existing, 'id'))
                    ->get()
            );
            $this->createImages($new, $pin, $uploads);
            $this->updateImages($existing);
        });
    }

    /**
     * @param  list<array{id: int, position: int}>  $new
     * @param  list<UploadedFile>  $uploads
     */
    private function createImages(array $new, Pin $pin, array $uploads): void
    {
        foreach ($new as $image) {
            $this->createPinImage->exec($uploads[$image['id']], $pin, $image['position'] + 1);
        }
    }

    /** @param list<array{id: int, position: int}> $existing */
    private function updateImages(array $existing): void
    {
        foreach ($existing as $image) {
            Image::where('id', $image['id'])->update(['position' => $image['position'] + 1]);
        }
    }

    /** @param Collection<int, Image> $images */
    private function removeImages(Collection $images): void
    {
        foreach ($images as $image) {
            $image->delete();
        }

        if ($images->isNotEmpty()) {
            DB::afterCommit(fn () => Storage::disk('public')->delete($images->pluck('name')->all()));
        }
    }
}
