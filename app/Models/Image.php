<?php

namespace App\Models;

use App\Models\Pin;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['pin_id', 'name', 'position'])]
#[Appends(['url'])]
#[WithoutTimestamps]
class Image extends Model
{
    use HasFactory;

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
        ];
    }

    /** @return BelongsTo<Pin, $this> */
    public function pin(): BelongsTo
    {
        return $this->belongsTo(Pin::class);
    }

    /** @return Attribute<string, never> */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn () => Storage::disk('public')->url($this->name),
        );
    }
}
