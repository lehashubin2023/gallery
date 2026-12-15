<?php

namespace App\DTOs;

use Illuminate\Http\UploadedFile;

readonly class NewPinImageDTO
{
    /**
     * Use the position in the final image order, where position one is the cover.
     */
    public function __construct(
        public UploadedFile $file,
        public int $position,
    ) {}
}
