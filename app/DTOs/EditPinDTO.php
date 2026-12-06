<?php

namespace App\DTOs;

readonly class EditPinDTO
{
    /** @param list<int>|null $tags */
    private function __construct(
        public ?string $title,
        public ?string $date,
        public ?array $tags,
        private bool $hasTitle,
    ) {}

    /** @param array{title?: string|null, date?: string, tags?: array<int, int|string>} $data */
    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? null,
            date: $data['date'] ?? date('Y-m-d'),
            tags: isset($data['tags']) ? array_values(array_map('intval', $data['tags'])) : [],
            hasTitle: array_key_exists('title', $data),
        );
    }

    /** @return array{title?: string|null, date?: string} */
    public function toArray(): array
    {
        $attributes = [];

        if ($this->hasTitle) {
            $attributes['title'] = $this->title;
        }

        if ($this->date !== null) {
            $attributes['date'] = $this->date;
        }

        return $attributes;
    }
}
