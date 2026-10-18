<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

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

    protected $fillable = ['name', 'is_minified', 'group', 'description', 'meta_description'];

    /**
     * Get full image path
     */
    protected function fullPath(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => storage_path('app/'.$this->name),
        );
    }

    /**
     * Get full minified image path
     */
    protected function fullMinifiedPath(): Attribute
    {
        $preparedMinifiedDirPath = ltrim(rtrim(self::MINIFIED_DIR, '/'), '/');

        return Attribute::make(
            get: fn (string $value) => storage_path('app/'.$preparedMinifiedDirPath.'/'.$this->name),
        );
    }
}
