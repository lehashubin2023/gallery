<?php

namespace App\DTOs;

readonly class TagDTO
{
    public function __construct(public string $title) {}

    /**
     * Return the writable attributes shared by tag creation and renaming.
     *
     * @return array{title: string}
     */
    public function toArray(): array
    {
        return ['title' => $this->title];
    }
}
