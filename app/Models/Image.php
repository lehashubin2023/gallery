<?php

namespace App\Models;

use App\Models\Pin;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $pin_id
 * @property int $position
 */
#[Fillable(['pin_id', 'name', 'position'])]
#[Appends(['url'])]
#[WithoutTimestamps]
class Image extends Model
{
    /** @use HasFactory<Factory<Image>> */
    use HasFactory;

    /**
     * Read pin IDs and image positions as integers.
     *
     * @return array{pin_id: string, position: string}
     */
    protected function casts(): array
    {
        return [
            'pin_id' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * Get the pin that owns this image.
     *
     * @return BelongsTo<Pin, $this>
     */
    public function pin(): BelongsTo
    {
        return $this->belongsTo(Pin::class);
    }

    /**
     * Build the public URL from the stored file name.
     *
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::disk('public')->url($this->name),
        );
    }
}
