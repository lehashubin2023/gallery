<?php

namespace App\DTOs;

use Illuminate\Http\UploadedFile;

readonly class NewPinImageDTO
{
    public function __construct(
        public UploadedFile $file,
        public int $position,
    ) {}
}
