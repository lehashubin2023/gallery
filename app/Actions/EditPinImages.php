<?php

namespace App\Actions;

use App\Jobs\DeleteImageFiles;
use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

// TODO: Review — called inside the pin update transaction, with the pin locked.
class EditPinImages
{
    public function __construct(private StoreImage $storeImage) {}

    /**
     * @param  list<string>  $order  Existing image IDs or new:0, new:1, ... (uploaded file indexes).
     * @param  list<UploadedFile>  $uploads
     */
    public function exec(Pin $pin, array $order, array $uploads): void
    {
        $images = $pin->images()->lockForUpdate()->get()->keyBy('id');
        $existingIds = [];
        $newIndexes = [];

        foreach ($order as $key) {
            if (str_starts_with($key, 'new:')) {
                $newIndexes[] = (int) substr($key, 4);
            } else {
                $id = (int) $key;
                if (! $images->has($id)) {
                    throw ValidationException::withMessages(['image_order' => 'An image no longer belongs to this pin. Reload it and try again.']);
                }
                $existingIds[] = $id;
            }
        }

        sort($newIndexes);
        if ($newIndexes !== array_keys($uploads)) {
            throw ValidationException::withMessages(['image_order' => 'Every uploaded image must appear exactly once in the order.']);
        }

        $removed = $images->except($existingIds);
        foreach ($removed as $image) {
            $image->delete();
        }

        // Avoid collisions with the unique (pin_id, position) index when swapping images.
        foreach ($images->only($existingIds)->values() as $index => $image) {
            $image->update(['position' => 128 + $index]);
        }

        foreach ($order as $index => $key) {
            if (str_starts_with($key, 'new:')) {
                $this->storeImage->exec($uploads[(int) substr($key, 4)], $pin, $index + 1);
            } else {
                $images->get((int) $key)->update(['position' => $index + 1]);
            }
        }

        if ($removed->isNotEmpty()) {
            DeleteImageFiles::dispatch($removed->map(fn ($image) => [
                'name' => $image->name,
                'minified_name' => $image->minified_name,
            ])->all())->afterCommit();
        }
    }
}
