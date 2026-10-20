<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Laravel\Scout\Searchable;

class Image extends Model
{
    use Searchable;

    const MINIFIED_DIR = '/minified';

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'id' => $this->getKey(),
            'description' => $this->description
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => 'int',
            'is_minified' => 'boolean',
            'is_main' => 'boolean',
        ];
    }

    protected $fillable = ['name', 'is_minified', 'is_copied_to_reserve_storage', 'is_main', 'group', 'description', 'meta_description'];

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'image_tags');
    }

    /**
     * Get full image path
     */
    protected function fullPath(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::path($this->name),
        );
    }

    /**
     * Get full minified image path
     */
    protected function fullMinifiedPath(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::path(self::MINIFIED_DIR.'/'.$this->minified_name),
        );
    }

    /**
     * Get full image url
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::url($this->name),
        );
    }

    /**
     * Get full minified image url
     */
    protected function minifiedUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::url(self::MINIFIED_DIR.'/'.$this->minified_name),
        );
    }

    /**
     * Get name of minified image
     */
    protected function minifiedName(): Attribute
    {
        return Attribute::make(
            get: fn () => pathinfo($this->name)['filename'].'.webp',
        );
    }
}
