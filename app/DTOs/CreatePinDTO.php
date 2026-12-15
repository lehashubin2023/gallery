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

    /**
     * Normalize tag IDs and assign consecutive positions to files in upload order.
     *
     * @param  array{title?: string|null, date?: string, tags?: array<int, int|string>, images?: array<int, UploadedFile>}  $data
     */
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

    /**
     * Return only the columns stored on the pin itself.
     *
     * @return array{title?: string|null, date: string|null}
     */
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
