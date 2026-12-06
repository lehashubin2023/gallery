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
            'minified_url' => $this->whenLoaded('mainImage', fn () => $this->mainImage?->minified_url),
        ];
    }
}
