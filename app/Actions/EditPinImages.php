<?php

namespace App\Actions;

use App\DTOs\ExistingPinImageDTO;
use App\DTOs\NewPinImageDTO;
use App\Models\Image;
use App\Models\Pin;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EditPinImages
{
    public function __construct(private CreatePinImage $createPinImage) {}

    /**
     * Apply the validated image order and remove any images omitted from it.
     *
     * @param  list<NewPinImageDTO>  $new
     * @param  list<ExistingPinImageDTO>  $existing
     */
    public function exec(Pin $pin, array $new, array $existing): void
    {
        DB::transaction(function () use ($new, $existing, $pin) {
            $this->removeImages(
                $pin->images()
                    ->whereNotIn('id', array_column($existing, 'id'))
                    ->get()
            );
            $this->createImages($new, $pin);
            $this->updateImages($existing);
        });
    }

    /**
     * Store new files at their positions in the combined image order.
     *
     * @param  list<NewPinImageDTO>  $new
     */
    private function createImages(array $new, Pin $pin): void
    {
        foreach ($new as $image) {
            $this->createPinImage->exec($pin, $image);
        }
    }

    /**
     * Update the positions of images retained by the editor.
     *
     * @param  list<ExistingPinImageDTO>  $existing
     */
    private function updateImages(array $existing): void
    {
        foreach ($existing as $image) {
            Image::whereKey($image->id)->update(['position' => $image->position]);
        }
    }

    /**
     * Delete the records now and remove their files after the transaction commits.
     *
     * @param  Collection<int, Image>  $images
     */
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
