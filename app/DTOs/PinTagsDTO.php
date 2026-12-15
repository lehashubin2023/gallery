<?php

namespace App\DTOs;

readonly class PinTagsDTO
{
    /** @param list<int> $ids */
    private function __construct(public array $ids) {}

    /**
     * Convert form values to a list of integer IDs for tag synchronization.
     *
     * @param  array<int, int|string>  $ids
     */
    public static function fromIds(array $ids): self
    {
        return new self(array_values(array_map('intval', $ids)));
    }
}
