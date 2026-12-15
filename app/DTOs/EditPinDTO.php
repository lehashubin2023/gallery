<?php

namespace App\DTOs;

readonly class EditPinDTO
{
    private function __construct(
        public ?string $title,
        public ?string $date,
        public PinTagsDTO $tags,
        private bool $hasTitle,
    ) {}

    /**
     * Default an omitted date to today and an omitted tag list to an empty list.
     *
     * @param  array{title?: string|null, date?: string, tags?: array<int, int|string>}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? null,
            date: $data['date'] ?? date('Y-m-d'),
            tags: PinTagsDTO::fromIds($data['tags'] ?? []),
            hasTitle: array_key_exists('title', $data),
        );
    }

    /**
     * Leave an omitted title untouched and preserve an explicit null to clear it.
     *
     * @return array{title?: string|null, date?: string}
     */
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
