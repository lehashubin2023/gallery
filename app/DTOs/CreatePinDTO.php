<?php

namespace App\DTOs;

use Illuminate\Http\UploadedFile;

readonly class CreatePinDTO
{
    /** @param list<NewPinImageDTO> $images */
    private function __construct(
        public ?string $title,
        public ?string $date,
        public PinTagsDTO $tags,
        public array $images,
        private bool $hasTitle,
    ) {}

    /** @param array{title?: string|null, date?: string, tags?: array<int, int|string>, images?: array<int, UploadedFile>} $data */
    public static function fromArray(array $data): self
    {
        $images = [];

        foreach (array_values($data['images'] ?? []) as $index => $file) {
            $images[] = new NewPinImageDTO($file, $index + 1);
        }

        return new self(
            title: $data['title'] ?? null,
            date: $data['date'] ?? date('Y-m-d'),
            tags: PinTagsDTO::fromIds($data['tags'] ?? []),
            images: $images,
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

        $attributes['date'] = $this->date;

        return $attributes;
    }
}
