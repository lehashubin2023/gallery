<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Image extends Model
{
    const MINIFIED_DIR = '/minified';

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pin_id' => 'integer',
            'position' => 'integer',
            'is_minified' => 'boolean',
            'is_copied_to_reserve_storage' => 'boolean',
        ];
    }

    protected $fillable = ['pin_id', 'name', 'is_minified', 'is_copied_to_reserve_storage', 'position'];

    protected $appends = ['full_path', 'full_minified_path', 'url', 'minified_url', 'minified_name'];

    /** @return BelongsTo<Pin, $this> */
    public function pin(): BelongsTo
    {
        return $this->belongsTo(Pin::class);
    }

    /**
     * Get full image path
     *
     * @return Attribute<string, never>
     */
    protected function fullPath(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::disk('public')->path($this->name),
        );
    }

    /**
     * Get full minified image path
     *
     * @return Attribute<string, never>
     */
    protected function fullMinifiedPath(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::disk('public')->path(self::MINIFIED_DIR.'/'.$this->minified_name),
        );
    }

    /**
     * Get full image url
     *
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::disk('public')->url($this->name),
        );
    }

    /**
     * Get full minified image url
     *
     * @return Attribute<string, never>
     */
    protected function minifiedUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::disk('public')->url(self::MINIFIED_DIR.'/'.$this->minified_name),
        );
    }

    /**
     * Get name of minified image
     *
     * @return Attribute<string, never>
     */
    protected function minifiedName(): Attribute
    {
        return Attribute::make(
            get: fn () => pathinfo($this->name)['filename'].'.webp',
        );
    }
}
