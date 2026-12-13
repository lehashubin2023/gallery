<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Scout\Searchable;

#[Fillable(['title', 'date'])]
#[WithoutTimestamps]
class Pin extends Model
{
    use Searchable, HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d'
        ];
    }

    /**
     * Get the indexable data array for the model.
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

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'pin_tags');
    }

    /** @return HasMany<Image, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class)
            ->orderBy('position', 'asc');
    }

    /** @return HasOne<Image, $this> */
    public function mainImage(): HasOne
    {
        return $this->hasOne(Image::class)
            ->where('position', 1);
    }
}
