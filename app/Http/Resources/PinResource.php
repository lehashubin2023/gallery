<?php

namespace App\Http\Resources;

use App\Models\Pin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/** @mixin Pin */
class PinResource extends JsonResource
{
    /**
     * Format the date for the editor and include the loaded image and tag relations.
     *
     * @return array{
     *     id: int,
     *     title: string|null,
     *     date: string,
     *     images: array<array-key, mixed>|MissingValue,
     *     tags: array<array-key, mixed>|MissingValue
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'date' => $this->date->toDateString(),
            'images' => $this->whenLoaded('images', fn () => ImageResource::collection($this->images)->resolve()),
            'tags' => $this->whenLoaded('tags', fn () => TagResource::collection($this->tags)->resolve()),
        ];
    }
}
