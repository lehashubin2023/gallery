<?php

namespace App\Jobs;

use App\Actions\MinifyImage as MinifyImageAction;
use App\Models\Image;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MinifyImage implements ShouldQueue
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
    public function handle(MinifyImageAction $minifyImage): void
    {
        $image = Image::where('id', $this->imageId)
            ->where('is_minified', false)
            ->first();

        if (empty($image)) {
            return;
        }

        $minifyImage->exec($image);
    }
}
