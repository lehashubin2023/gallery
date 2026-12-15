<?php

namespace App\Actions;

use App\DTOs\ExistingPinImageDTO;
use App\DTOs\NewPinImageDTO;
use Illuminate\Http\UploadedFile;

class SeparateImagesByType
{
    /**
     * Split a validated order into uploads and retained images, preserving one-based positions.
     *
     * @param  list<string>  $order  Existing image IDs or new:0, new:1, ... (uploaded file indexes).
     * @param  list<UploadedFile>  $uploads
     * @return array{list<NewPinImageDTO>, list<ExistingPinImageDTO>}
     */
    public function exec(array $order, array $uploads): array
    {
        $new = [];
        $existing = [];

        foreach ($order as $index => $key) {
            if (str_starts_with($key, 'new:')) {
                $uploadIndex = (int) substr($key, 4);
                $new[] = new NewPinImageDTO($uploads[$uploadIndex], $index + 1);
            } else {
                $existing[] = new ExistingPinImageDTO((int) $key, $index + 1);
            }
        }

        return [$new, $existing];
    }
}
