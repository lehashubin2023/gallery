<?php

namespace App\Jobs;

use App\Models\Image;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CopyImageToReserveStorage implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(private int $imageId)
    {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $image = Image::where('id', $this->imageId)
            ->where('is_copied_to_reserve_storage', false)
            ->first();

        if (empty($image)) {
            return;
        }

        // $copyImageToReserveStorage($image);
    }
}
