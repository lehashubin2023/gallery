<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Scout\Searchable;

/** @property CarbonInterface $date */
#[Fillable(['title', 'date'])]
#[WithoutTimestamps]
class Pin extends Model
{
    /** @use HasFactory<Factory<Pin>> */
    use HasFactory, Searchable;

    /**
     * Serialize the pin date without a time component.
     *
     * @return array{date: string}
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    /**
     * Index the pin ID and the optional title for gallery searches.
     *
     * @return array{id: int, title: string|null}
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->getKey(),
            'title' => $this->title,
        ];
    }

    /**
     * Get the tags assigned through the pin_tags table.
     *
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'pin_tags');
    }

    /**
     * Get all images in display order, starting with the cover.
     *
     * @return HasMany<Image, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class)
            ->orderBy('position', 'asc');
    }

    /**
     * Get the image at position one for use as the cover.
     *
     * @return HasOne<Image, $this>
     */
    public function mainImage(): HasOne
    {
        return $this->hasOne(Image::class)
            ->where('position', 1);
    }
}
