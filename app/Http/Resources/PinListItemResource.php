<?php

namespace App\Http\Resources;

use App\Models\Pin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/** @mixin Pin */
class PinListItemResource extends JsonResource
{
    /**
     * Include the ordered images in a gallery card when the relation is loaded.
     *
     * @return array{id: int, images: array<array-key, mixed>|MissingValue}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'images' => $this->whenLoaded('images', fn () => ImageResource::collection($this->images)->resolve($request)),
        ];
    }
}
