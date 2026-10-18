<?php

namespace App\Jobs;

use App\Models\Image;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MinifyImage implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private int $imageId,
        private MinifyImage $minifyImage
    )
    {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $image = Image::where('id', $this->imageId)
            ->where('is_minified', false)
            ->first();

        if (empty($image)) {
            return;
        }

        $this->minifyImage($image);
    }
}
