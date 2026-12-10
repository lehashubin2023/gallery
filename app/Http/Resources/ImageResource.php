<?php

namespace App\Http\Resources;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Image */
class ImageResource extends JsonResource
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
            'position' => $this->position,
            // TODO: Review — originals for fullscreen and a fallback while the preview is processing.
            'url' => $this->url,
            'minified_url' => $this->is_minified ? $this->minified_url : $this->url,
        ];
    }
}
