<?php

namespace Tests\Unit;

use App\Actions\SeparateImagesByType;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class SeparateImagesByTypeTest extends TestCase
{
    public function test_mixed_order_uses_upload_indexes_and_keeps_absolute_positions(): void
    {
        $first = UploadedFile::fake()->create('first.jpg');
        $second = UploadedFile::fake()->create('second.jpg');

        [$new, $existing] = (new SeparateImagesByType)->exec(
            ['new:1', '8', 'new:0', '3'],
            [$first, $second],
        );

        $this->assertSame([$second, $first], array_column($new, 'file'));
        $this->assertSame([1, 3], array_column($new, 'position'));
        $this->assertSame([8, 3], array_column($existing, 'id'));
        $this->assertSame([2, 4], array_column($existing, 'position'));
    }
}
