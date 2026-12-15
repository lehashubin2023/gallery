<?php

namespace App\DTOs;

readonly class ExistingPinImageDTO
{
    public function __construct(
        public int $id,
        public int $position,
    ) {}
}
