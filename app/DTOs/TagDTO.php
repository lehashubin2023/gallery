<?php

namespace App\DTOs;

readonly class TagDTO
{
    public function __construct(public string $title) {}

    /** @return array{title: string} */
    public function toArray(): array
    {
        return ['title' => $this->title];
    }
}
