<?php

namespace App\Jobs;

use App\Models\Image;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class DeleteImageFiles implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 120];

    /** @param array<int, array{name: string, minified_name: string}> $images */
    public function __construct(public array $images) {}

    public function handle(): void
    {
        foreach ($this->images as $image) {
            Storage::disk('public')->delete($image['name']);
            Storage::disk('public')->delete(Image::MINIFIED_DIR.'/'.$image['minified_name']);
            Storage::disk('windows')->delete($image['name']);
        }
    }
}
