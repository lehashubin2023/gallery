<?php

namespace App\DTOs;

readonly class ExistingPinImageDTO
{
    /**
     * Use the position in the final image order, where position one is the cover.
     */
    public function __construct(
        public int $id,
        public int $position,
    ) {}
}
