<?php

namespace App\Jobs;

use App\Actions\CopyImageToReserveStorage as CopyImageToReserveStorageAction;
use App\Models\Image;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CopyImageToReserveStorage implements ShouldQueue
{
    use Queueable;

    public $tries = 5;

    public $backoff = [10, 30, 60, 120];

    /**
     * Create a new job instance.
     */
    public function __construct(private int $imageId)
    {}

    /**
     * Execute the job.
     */
    public function handle(CopyImageToReserveStorageAction $copyImageToReserveStorage): void
    {
        $image = Image::where('id', $this->imageId)
            ->where('is_copied_to_reserve_storage', false)
            ->first();

        if (empty($image)) {
            return;
        }

        $copyImageToReserveStorage->exec($image);
    }
}
