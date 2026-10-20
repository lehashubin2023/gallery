<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Image extends Model
{
    const MINIFIED_DIR = '/minified';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => 'int',
            'is_minified' => 'boolean'
        ];
    }

    protected $fillable = ['name', 'is_minified', 'is_copied_to_reserve_storage', 'group', 'description', 'meta_description'];

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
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
        $preparedMinifiedDirPath = ltrim(rtrim(self::MINIFIED_DIR, '/'), '/');
        $changedExtenstionName = pathinfo($this->name)['filename'].'.webp';

        return Attribute::make(
            get: fn () => Storage::path($preparedMinifiedDirPath.'/'.$changedExtenstionName),
        );
    }
}
