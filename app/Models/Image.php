<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Image extends Model
{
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
}
