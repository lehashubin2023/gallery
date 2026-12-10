<?php

namespace App\Http\Resources;

use App\Models\Pin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Pin */
class PinIndexResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'minified_url' => $image->is_minified ? $image->minified_url : $image->url,
            ])),
            'minified_url' => $this->whenLoaded('mainImage', fn () => $this->mainImage?->minified_url),
        ];
    }
}
